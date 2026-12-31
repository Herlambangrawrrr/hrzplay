@php($editing = $news->exists)
@php($publishedAtLocal = $news->published_at?->copy()->setTimezone('Asia/Jakarta')->format('Y-m-d\\TH:i'))
<form
    action="{{ $editing ? route('admin.news.update', $news) : route('admin.news.store') }}"
    method="POST"
    enctype="multipart/form-data"
    class="admin-news-form"
>
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="admin-news-panel">
        <div class="admin-news-form-grid">
            <div class="admin-news-field" style="grid-column:1/-1">
                <label for="title">Judul berita *</label>
                <input id="title" name="title" type="text" maxlength="180" required value="{{ old('title', $news->title) }}" placeholder="Contoh: Update terbaru Mobile Legends sudah tersedia">
                @error('title')<span class="admin-news-error">{{ $message }}</span>@enderror
            </div>
            <div class="admin-news-field">
                <label for="slug">Slug URL (opsional)</label>
                <input id="slug" name="slug" type="text" maxlength="200" value="{{ old('slug', $news->slug) }}" placeholder="update-mobile-legends">
                <small>Kosongkan agar URL dibuat otomatis dari judul.</small>
                @error('slug')<span class="admin-news-error">{{ $message }}</span>@enderror
            </div>
            <div class="admin-news-field">
                <label for="category">Kategori *</label>
                <select id="category" name="category" required>
                    @foreach ($categories as $key => $label)
                        <option value="{{ $key }}" @selected(old('category', $news->category) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('category')<span class="admin-news-error">{{ $message }}</span>@enderror
            </div>
            <div class="admin-news-field" style="grid-column:1/-1">
                <label for="excerpt">Ringkasan singkat</label>
                <textarea id="excerpt" name="excerpt" rows="3" style="min-height:88px" maxlength="320" placeholder="Tulis ringkasan yang akan tampil di kartu berita dan homepage...">{{ old('excerpt', $news->excerpt) }}</textarea>
                <small>Maksimal 320 karakter. Buat singkat dan mudah dipahami.</small>
                @error('excerpt')<span class="admin-news-error">{{ $message }}</span>@enderror
            </div>
            <div class="admin-news-field" style="grid-column:1/-1">
                <label for="content">Isi berita *</label>
                <textarea id="content" name="content" required placeholder="Tulis isi berita di sini. Gunakan paragraf baru untuk memisahkan bagian...">{{ old('content', $news->content) }}</textarea>
                <small>Isi disimpan sebagai teks biasa. Baris baru akan ditampilkan sebagai paragraf/baris baru di halaman publik.</small>
                @error('content')<span class="admin-news-error">{{ $message }}</span>@enderror
            </div>
        </div>
    </div>

    <div class="admin-news-panel">
        <div class="admin-news-form-grid">
            <div class="admin-news-field">
                <label for="thumbnail">Gambar utama</label>
                <input id="thumbnail" name="thumbnail" type="file" accept="image/jpeg,image/png,image/webp,image/avif">
                <small>JPG, PNG, WebP, atau AVIF. Maksimal 4 MB.</small>
                @if ($editing && $news->thumbnail)
                    <div class="admin-news-preview"><img src="{{ asset('storage/' . $news->thumbnail) }}" alt=""><span>Gambar saat ini</span></div>
                @endif
                @error('thumbnail')<span class="admin-news-error">{{ $message }}</span>@enderror
            </div>
            <div class="admin-news-field">
                <label for="thumbnail_alt">Deskripsi gambar (alt text)</label>
                <input id="thumbnail_alt" name="thumbnail_alt" type="text" maxlength="180" value="{{ old('thumbnail_alt', $news->thumbnail_alt) }}" placeholder="Deskripsi singkat gambar">
                @error('thumbnail_alt')<span class="admin-news-error">{{ $message }}</span>@enderror
            </div>
            <div class="admin-news-field">
                <label for="status">Status artikel *</label>
                <select id="status" name="status" required>
                    <option value="draft" @selected(old('status', $news->status ?: 'draft') === 'draft')>Simpan sebagai draft</option>
                    <option value="published" @selected(old('status', $news->status) === 'published')>Terbitkan</option>
                </select>
                @error('status')<span class="admin-news-error">{{ $message }}</span>@enderror
            </div>
            <div class="admin-news-field">
                <label for="published_at">Tanggal terbit (WIB)</label>
                <input
                    id="published_at"
                    name="published_at"
                    type="datetime-local"
                    value="{{ old('published_at', $publishedAtLocal) }}"
                >
                <small>Gunakan waktu Indonesia Barat (WIB). Jika status Terbitkan dan dikosongkan, waktu sekarang digunakan.</small>
                @error('published_at')<span class="admin-news-error">{{ $message }}</span>@enderror
            </div>
        </div>
        <label class="admin-news-checkbox" style="margin-top:16px">
            <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $news->is_featured))>
            <span><strong>Tampilkan sebagai berita pilihan</strong><br><small>Artikel ini akan diprioritaskan pada bagian berita pilihan di halaman Berita.</small></span>
        </label>
    </div>

    <div class="admin-news-panel">
        <h2>Terjemahan Inggris (opsional)</h2>
        <p>Judul dan isi Inggris diperlukan agar versi Inggris tampil. Ringkasan dan alt text bersifat opsional.</p>
        <div class="admin-news-form-grid">
            <div class="admin-news-field" style="grid-column:1/-1">
                <label for="title_en">Judul Inggris</label>
                <input id="title_en" name="title_en" type="text" maxlength="180" value="{{ old('title_en', $news->title_en) }}">
                @error('title_en')<span class="admin-news-error">{{ $message }}</span>@enderror
            </div>
            <div class="admin-news-field" style="grid-column:1/-1">
                <label for="excerpt_en">Ringkasan Inggris</label>
                <textarea id="excerpt_en" name="excerpt_en" maxlength="320">{{ old('excerpt_en', $news->excerpt_en) }}</textarea>
                @error('excerpt_en')<span class="admin-news-error">{{ $message }}</span>@enderror
            </div>
            <div class="admin-news-field" style="grid-column:1/-1">
                <label for="content_en">Isi Inggris (Markdown)</label>
                <textarea id="content_en" name="content_en">{{ old('content_en', $news->content_en) }}</textarea>
                @error('content_en')<span class="admin-news-error">{{ $message }}</span>@enderror
            </div>
            <div class="admin-news-field" style="grid-column:1/-1">
                <label for="thumbnail_alt_en">Alt text Inggris</label>
                <input id="thumbnail_alt_en" name="thumbnail_alt_en" type="text" maxlength="180" value="{{ old('thumbnail_alt_en', $news->thumbnail_alt_en) }}">
                @error('thumbnail_alt_en')<span class="admin-news-error">{{ $message }}</span>@enderror
            </div>
        </div>
    </div>

    <div class="admin-news-form-actions">
        <button type="submit" class="admin-news-primary">{{ $editing ? 'Simpan perubahan' : 'Simpan berita' }}</button>
        <a href="{{ route('admin.news.index') }}" class="admin-news-secondary">Kembali</a>
    </div>
</form>
