<fieldset><legend>Topik</legend>
    <div class="options">@foreach ($topics as $topic)<label class="check"><input type="checkbox" name="topik[]" value="{{ $topic->id }}" @checked(in_array($topic->id, $chosen))> {{ $topic->name }}</label>@endforeach</div>
    @error('topik')<p class="field-error">Pilih minimal satu topik atau tulis topik baru.</p>@enderror
</fieldset>
<x-field name="topik_baru" label="Topik baru (opsional)" maxlength="80" />
