<x-mail::message>
# Verifikasi Email Akun Anda

Halo **{{ $user->name }}**,

Terima kasih telah mendaftar pada **Sistem Manajemen Aset UPT-IJK Universitas Darma Persada**. Gunakan kode verifikasi (OTP) berikut untuk mengaktifkan akun Anda:

<x-mail::panel>
<div style="text-align: center; font-size: 28px; font-weight: 700; letter-spacing: 0.3em; padding: 8px 0;">
{{ $otpCode }}
</div>
</x-mail::panel>

Kode ini berlaku selama **{{ $expiresInMinutes }} menit** dan hanya dapat digunakan satu kali. Demi keamanan, jangan bagikan kode ini kepada siapa pun.

Jika Anda tidak merasa melakukan pendaftaran akun ini, abaikan email ini.

Salam,<br>
**UPT Infrastruktur & Jaringan Komputer**<br>
Universitas Darma Persada
</x-mail::message>
