@include('auth.parts.field', [
    'key' => 'password', 'label' => $firstLabel, 'kind' => 'password',
    'auto' => 'new-password', 'placeholder' => 'Minimal 8 karakter',
])
@include('auth.parts.field', [
    'key' => 'password_confirmation', 'label' => 'Konfirmasi kata sandi', 'kind' => 'password',
    'auto' => 'new-password', 'placeholder' => 'Ulangi kata sandi',
])
