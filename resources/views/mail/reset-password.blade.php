<x-mail::message>
# Permintaan Atur Ulang Kata Sandi

Halo **{{ $user->name }}**,

Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda pada **Sistem Manajemen Aset UPT-IJK Universitas Darma Persada**. Klik tombol di bawah ini untuk membuat kata sandi baru:

<x-mail::button :url="$resetUrl" color="primary">
Atur Ulang Kata Sandi
</x-mail::button>

Tautan ini berlaku selama **{{ $expiresInMinutes }} menit** dan hanya dapat digunakan satu kali. Demi keamanan akun Anda, jangan bagikan tautan ini kepada siapa pun.

Jika Anda tidak merasa mengajukan permintaan reset kata sandi, abaikan email ini — kata sandi akun Anda tidak akan berubah.

Salam,<br>
**UPT Infrastruktur & Jaringan Komputer**<br>
Universitas Darma Persada

<x-mail::subcopy>
Jika tombol **Atur Ulang Kata Sandi** tidak dapat diklik, salin dan tempel URL berikut ke browser Anda: [{{ $resetUrl }}]({{ $resetUrl }})
</x-mail::subcopy>
</x-mail::message>
