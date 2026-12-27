<x-layouts.app title="Profil">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-800">Profil</h1>
        <p class="mt-1 text-sm text-slate-600">{{ $pengguna->nama }} · {{ $pengguna->email }}</p>
    </div>

    <form method="POST" action="{{ route('profil.password') }}"
        class="grid max-w-xl gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @method('PUT')

        <h2 class="text-lg font-semibold text-slate-800">Ganti Password</h2>

        <div>
            <label for="current_password" class="mb-1 block text-sm font-semibold text-slate-700">Password lama</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password"
                class="input input-bordered w-full @error('current_password') input-error @enderror"
                @error('current_password') aria-invalid="true" aria-describedby="current-password-error" @enderror required>
            @error('current_password')
                <p id="current-password-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-1 block text-sm font-semibold text-slate-700">Password baru</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8"
                class="input input-bordered w-full @error('password') input-error @enderror"
                aria-describedby="password-hint @error('password') password-error @enderror"
                @error('password') aria-invalid="true" @enderror required>
            <p id="password-hint" class="mt-1 text-sm text-slate-500">Minimal 8 karakter.</p>
            @error('password')
                <p id="password-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="mb-1 block text-sm font-semibold text-slate-700">Konfirmasi password baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                class="input input-bordered w-full @error('password_confirmation') input-error @enderror"
                @error('password_confirmation') aria-invalid="true" aria-describedby="password-confirmation-error" @enderror required>
            @error('password_confirmation')
                <p id="password-confirmation-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div><button type="submit" class="btn btn-primary">Simpan Password</button></div>
    </form>
</x-layouts.app>
