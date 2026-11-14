{{-- Label langkah proses (nama yang mudah dipahami), berwarna sesuai peran. Param: $kode --}}
<span class="pill {{ \App\Support\Tampilan::lane(\App\Support\Bpmn::element($kode)['lane'])['soft'] }}">{{ \App\Support\Langkah::judul($kode) }}</span>
