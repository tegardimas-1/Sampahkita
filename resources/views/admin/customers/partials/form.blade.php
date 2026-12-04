<label>Nama lengkap
    <input class="plain-input" type="text" name="name" value="{{ old('name', $customer?->name) }}" maxlength="255" required autocomplete="name">
</label>
@error('name')<small class="field-error">{{ $message }}</small>@enderror
<label>Email
    <input class="plain-input" type="email" name="email" value="{{ old('email', $customer?->email) }}" maxlength="255" required autocomplete="email">
</label>
@error('email')<small class="field-error">{{ $message }}</small>@enderror
<label>Nomor telepon <span class="label-optional">(opsional)</span>
    <input class="plain-input" type="tel" name="phone" value="{{ old('phone', $customer?->phone) }}" maxlength="30" autocomplete="tel">
</label>
@error('phone')<small class="field-error">{{ $message }}</small>@enderror
<label>RT tempat tinggal
    <select name="rt" required>
        <option value="">{{ $customer && ! $customer->rt ? 'Belum ditentukan — pilih RT' : 'Pilih RT' }}</option>
        @foreach (config('bank-sampah.rts', []) as $rt)
            <option value="{{ $rt }}" @selected(old('rt', $customer?->rt) === $rt)>{{ $rt }}</option>
        @endforeach
    </select>
</label>
@error('rt')<small class="field-error">{{ $message }}</small>@enderror
<label>Kata sandi @if ($customer)<span class="label-optional">(kosongkan jika tidak diubah)</span>@endif
    <input class="plain-input" type="password" name="password" minlength="8" {{ $customer ? '' : 'required' }} autocomplete="{{ $customer ? 'new-password' : 'new-password' }}">
</label>
@error('password')<small class="field-error">{{ $message }}</small>@enderror
<label>Konfirmasi kata sandi
    <input class="plain-input" type="password" name="password_confirmation" minlength="8" {{ $customer ? '' : 'required' }} autocomplete="new-password">
</label>
<label>Status akun
    <select name="account_status" required>
        @foreach (['pending' => 'Menunggu persetujuan', 'approved' => 'Aktif / disetujui', 'rejected' => 'Ditolak / nonaktif'] as $status => $label)
            <option value="{{ $status }}" @selected(old('account_status', $customer?->account_status ?? 'pending') === $status)>{{ $label }}</option>
        @endforeach
    </select>
</label>
@error('account_status')<small class="field-error">{{ $message }}</small>@enderror
