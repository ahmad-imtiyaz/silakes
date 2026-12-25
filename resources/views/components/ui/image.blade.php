{{-- Gambar dari slot yang bisa diganti lewat /admin/tampilan (AGENT.md §8.4), mis. name="login".
     Teks alt unggahan Kepala Lab dipakai bila ada; alt kosong ("") tetap kosong untuk gambar dekoratif. --}}
@props(['name', 'alt', 'eager' => false])

<img src="{{ \App\Support\SiteImages::url($name) }}" alt="{{ $alt === '' ? '' : \App\Support\SiteImages::alt($name, $alt) }}" @unless ($eager) loading="lazy" @endunless {{ $attributes }}>
