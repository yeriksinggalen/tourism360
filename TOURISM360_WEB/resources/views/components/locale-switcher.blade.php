<form method="POST" action="{{ route('locale.update') }}" class="locale-switcher" aria-label="{{ __('Choose language') }}">
    @csrf
    <button type="submit" name="locale" value="id" aria-label="{{ __('Indonesian') }}" title="{{ __('Indonesian') }}" aria-pressed="{{ app()->isLocale('id') ? 'true' : 'false' }}" @class(['is-active' => app()->isLocale('id')])>ID</button>
    <button type="submit" name="locale" value="en" aria-label="{{ __('English') }}" title="{{ __('English') }}" aria-pressed="{{ app()->isLocale('en') ? 'true' : 'false' }}" @class(['is-active' => app()->isLocale('en')])>EN</button>
</form>
