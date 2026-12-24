<?php

namespace App\Http\Requests;

use App\Http\Controllers\CheckoutController;
use App\Models\BankAccount;
use App\Services\Payments\Gateways;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

/** What a customer writes after sending money by hand. The link is signed, so only the buyer has this page. */
class ManualPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');
        abort_unless(Gateways::manual($order->payment_method) && ! $order->isClosed(), 404);
        // Sent twice, or already paid: nothing more to tell.
        if ($order->payment_status === 'review' || $order->paid_amount >= $order->advanceDue()) {
            throw new HttpResponseException(redirect(CheckoutController::link('order.confirmed', $order))->with('ok', __('We already have the details of this payment.')));
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $isWallet = isset(Gateways::WALLETS[$this->route('order')->payment_method]);
        $this->merge([
            'sender' => $isWallet ? bd_phone(is_string($this->sender) ? $this->sender : null) : $this->sender,
            'transaction_id' => strtoupper(trim((string) $this->string('transaction_id'))) ?: null,
        ]);
    }

    public function rules(): array
    {
        $isBank = $this->isBank();
        $trx = $this->route('order')->payment_method === 'bkash' ? 'regex:/^[A-Z0-9]{8,12}$/' : 'regex:/^[A-Z0-9 ._\/-]{4,60}$/';

        return [
            'sender' => ['required', 'string', $isBank ? 'max:60' : 'max:30'],
            'transaction_id' => [$isBank ? 'nullable' : 'required', $trx, Rule::unique('payments', 'transaction_id')],
            'bank_account_id' => [$isBank ? 'required' : 'exclude', Rule::exists('bank_accounts', 'id')->where('is_active', true)],
            'receipt' => [$isBank ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:8192'],
        ];
    }

    public function messages(): array
    {
        return [
            'sender.required' => $this->isBank() ? __('Please write your name or the account you paid from') : __('Please write the number you paid from').' ('.Gateways::label($this->route('order')->payment_method).')',
            'transaction_id.*' => __('Please write the correct TrxID'),
            'transaction_id.unique' => __('This TrxID has been used already'),
            'bank_account_id.*' => __('Please tick the account you sent the money to'),
            'receipt.required' => __('Please add the receipt as a PDF or a photo'),
            'receipt.uploaded' => __('The receipt is too big. Please choose a file under 8 MB.'),
            'receipt.max' => __('The receipt is too big. Please choose a file under 8 MB.'),
            'receipt.mimes' => __('The receipt must be a PDF, JPG, PNG or WebP file'),
        ];
    }

    public function account(): ?BankAccount
    {
        return $this->isBank() ? BankAccount::find($this->validated('bank_account_id')) : null;
    }

    private function isBank(): bool
    {
        return $this->route('order')->payment_method === 'bank';
    }
}
