{{-- Email atur ulang kata sandi. Gaya ditulis langsung di tag (aturan email: banyak aplikasi email mengabaikan <style>). --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Atur ulang kata sandi</title>
</head>
<body style="margin:0;padding:0;background:#FDF5F6;font-family:Arial,Helvetica,sans-serif;color:#2B1B1F;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FDF5F6;padding:32px 12px;">
    <tr><td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;">
            {{-- Kop --}}
            <tr><td align="center" style="padding-bottom:20px;">
                <span style="font-family:Georgia,'Times New Roman',serif;font-size:28px;color:#9B4555;">{{ $toko }}</span>
            </td></tr>

            {{-- Isi --}}
            <tr><td style="background:#ffffff;border:1px solid #F3DDE2;border-radius:16px;padding:32px 28px;">
                <p style="margin:0 0 14px;font-size:18px;font-weight:bold;">Halo {{ $nama }},</p>
                <p style="margin:0 0 22px;font-size:15px;line-height:1.6;color:#5A4A4E;">
                    Kami menerima permintaan untuk mengatur ulang kata sandi akun kamu di {{ $toko }}.
                    Klik tombol di bawah untuk membuat kata sandi baru.
                </p>

                <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto 22px;">
                    <tr><td align="center" style="background:#9B4555;border-radius:999px;">
                        <a href="{{ $url }}" target="_blank"
                           style="display:inline-block;padding:13px 30px;font-size:15px;font-weight:bold;color:#ffffff;text-decoration:none;">Atur Ulang Kata Sandi</a>
                    </td></tr>
                </table>

                <p style="margin:0 0 10px;font-size:13px;line-height:1.6;color:#7A6A6E;">
                    Link ini berlaku selama <b>{{ $menit }} menit</b>.
                    Kalau kamu tidak merasa meminta, abaikan saja email ini. Kata sandi kamu tidak akan berubah.
                </p>

                <p style="margin:18px 0 0;padding-top:16px;border-top:1px solid #F3DDE2;font-size:12px;line-height:1.6;color:#9A8A8E;">
                    Tombol tidak bisa diklik? Salin link ini ke browser:<br>
                    <a href="{{ $url }}" style="color:#9B4555;word-break:break-all;">{{ $url }}</a>
                </p>
            </td></tr>

            {{-- Kaki --}}
            <tr><td align="center" style="padding-top:18px;font-size:12px;line-height:1.6;color:#9A8A8E;">
                Salam hangat, {{ $toko }} 💐
                @if ($wa)<br>Butuh bantuan? WhatsApp {{ $wa }}@endif
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
