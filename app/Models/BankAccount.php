<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One of the shop owner's own bank accounts or cards. Customers send money to it and upload the receipt. */
class BankAccount extends Model
{
    public const KINDS = ['account' => 'Bank account', 'card' => 'Bank card'];

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    /** A card number in groups of four. Account numbers stay as the admin wrote them. */
    public function shownNumber(): string
    {
        $digits = (string) preg_replace('/\D/', '', $this->number);

        return $this->kind === 'card' && strlen($digits) >= 12 ? trim(chunk_split($digits, 4, ' ')) : $this->number;
    }

    /** Kept on the payment, so it stays right when the account is changed or deleted later. */
    public function summary(): string
    {
        return mb_substr("{$this->bank_name}, {$this->account_name}, {$this->shownNumber()}", 0, 200);
    }
}
