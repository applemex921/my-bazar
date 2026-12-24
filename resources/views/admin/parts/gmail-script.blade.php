// This script sends the emails of your shop from this Google account.
// Keep it private: whoever has the secret below can send email as you.
const SECRET = '{{ $secret }}';

function doPost(request) {
  try {
    const mail = JSON.parse(request.postData.contents);
    if (mail.secret !== SECRET) return answer({ ok: false, error: 'the secret in the script is not the one from the shop' });
    const options = { htmlBody: mail.html || undefined, name: mail.name || undefined };
    if (mail.reply_to) options.replyTo = mail.reply_to;
    MailApp.sendEmail(mail.to, mail.subject, mail.text || ' ', options);
    return answer({ ok: true, left: MailApp.getRemainingDailyQuota() });
  } catch (error) {
    return answer({ ok: false, error: String(error.message || error) });
  }
}

function doGet() {
  return answer({ ok: true, message: 'The shop can send email through this script.' });
}

// Press Run once with this function chosen, so Google asks for your permission.
function allow() {
  Logger.log('Emails left today: ' + MailApp.getRemainingDailyQuota());
}

function answer(data) {
  return ContentService.createTextOutput(JSON.stringify(data)).setMimeType(ContentService.MimeType.JSON);
}
