<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

final class ProfileIdentityMail extends Mailable
{
    public function __construct(public readonly ?string $verificationCode = null) {}

    public function build(): self
    {
        return $this->subject($this->verificationCode === null
            ? 'Email masuk HRZPLAY telah berubah'
            : 'Konfirmasi alamat email HRZPLAY')
            ->text('mail.profile-identity');
    }
}
