<?php
require __DIR__.'/vendor/autoload.php';

use Dompdf\Dompdf;

$html = '
<div style="font-family: Arial, sans-serif; font-size: 14px; line-height: 1.5;">
Soal: Apa nama ibu kota negara Indonesia saat ini (sebelum pindah ke IKN)?<br>
A. Bandung<br>
B. Surabaya<br>
C. Jakarta<br>
D. Medan<br>
Jawaban: C<br>
Poin: 20<br><br>

Soal: Berapa hasil dari 15 + 25 - 10?<br>
A. 20<br>
B. 30<br>
C. 40<br>
D. 50<br>
Jawaban: B<br>
Poin: 20<br><br>

Soal: Siapakah Presiden pertama Republik Indonesia?<br>
A. B.J. Habibie<br>
B. Soekarno<br>
C. Soeharto<br>
D. Joko Widodo<br>
Jawaban: B<br>
Poin: 20<br><br>

Soal: Planet manakah yang dijuluki sebagai Planet Merah?<br>
A. Venus<br>
B. Jupiter<br>
C. Saturnus<br>
D. Mars<br>
Jawaban: D<br>
Poin: 20<br><br>

Soal: Apa rumus kimia untuk senyawa Air?<br>
A. O2<br>
B. CO2<br>
C. H2O<br>
D. NaCl<br>
Jawaban: C<br>
Poin: 20
</div>
';

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

file_put_contents(__DIR__ . '/public/soal_kuis_dikelas.pdf', $dompdf->output());

echo "PDF berhasil dibuat!\n";
