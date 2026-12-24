<x-card.card>
    <x-slot name="header">Settings</x-slot>
    <div class="divider m-0"></div>
    <div class="flex flex-col gap-4">
        <form
            method="POST"
            action="{{ route('admin.settings.update') }}"
            x-data="settingsForm()"
            @submit.prevent="handleSubmit"
        >
            @csrf
            @method('PATCH')

            <div class="flex flex-col gap-4">
                @foreach ($settings as $setting)
                    <div class="flex items-center gap-4">
                        <div class="w-48 font-semibold">{{ ucfirst(str_replace('_', ' ', $setting->key)) }}</div>
                        <div class="flex-1">
                            @if ($setting->valid_entries)
                                <select
                                    name="settings[{{ $setting->key }}]"
                                    class="select-bordered select w-full"
                                    @if ($setting->key === 'local_auth_enabled')
                                        x-ref="localAuthSelect"
                                        @change="onLocalAuthChange($event)"
                                    @endif
                                >
                                    @foreach (json_decode($setting->valid_entries) as $entry)
                                        <option value="{{ $entry }}" {{ $setting->value == $entry ? 'selected' : '' }}>
                                            {{ ucfirst(str_replace('_', ' ', $entry)) }}
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <input
                                    type="text"
                                    name="settings[{{ $setting->key }}]"
                                    class="input-bordered input w-full"
                                    value="{{ $setting->value }}"
                                />
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary btn-sm">Save Settings</button>
            </div>

            {{-- Disabling local sign-in is deliberately gated by a separate confirmation before submitting settings. --}}
            <dialog id="local_auth_modal" class="modal" x-ref="modal">
                <div class="modal-box">
                    <h3 class="flex items-center gap-2 text-lg font-bold">
                        <x-heroicon-o-exclamation-triangle class="h-6 w-6 shrink-0 text-warning" aria-hidden="true" />
                        Disable Local Authentication?
                    </h3>

                    <div x-show="step === 1" x-transition>
                        <p class="py-4 text-sm text-base-content/80">
                            You are about to <strong>disable local authentication</strong>. Users will no longer be able
                            to log in with local credentials. <br /><br />
                            Are you sure you want to continue?
                        </p>
                        <div class="modal-action">
                            <button type="button" class="btn btn-ghost" @click="cancelModal">Cancel</button>
                            <button type="button" class="btn btn-warning" @click="step = 2">Yes, continue</button>
                        </div>
                    </div>

                    <div x-show="step === 2" x-transition>
                        <p class="py-4 text-sm text-base-content/80">
                            <strong>Final confirmation:</strong> This will immediately affect all users relying on local
                            authentication. Please confirm you understand the consequences.
                        </p>
                        <div class="modal-action">
                            <button type="button" class="btn btn-ghost" @click="cancelModal">Cancel</button>
                            <button type="button" class="btn btn-error" @click="confirmAndSubmit">
                                Confirm — Disable Local Auth
                            </button>
                        </div>
                    </div>
                </div>
            </dialog>
        </form>
    </div>
</x-card.card>

<script>
    function settingsForm() {
        return {
            step: 1,
            pendingSubmit: false,

            onLocalAuthChange(event) {
                if (event.target.value === 'false') {
                    this.step = 1;
                    this.$refs.modal.showModal();
                }
            },

            cancelModal() {
                // Revert the confirmation-triggering choice before closing so a later save cannot disable auth silently.
                const select = this.$refs.localAuthSelect;
                if (select) {
                    for (const option of select.options) {
                        if (option.value !== 'false') {
                            option.selected = true;
                            break;
                        }
                    }
                }
                this.$refs.modal.close();
                this.pendingSubmit = false;
            },

            confirmAndSubmit() {
                this.$refs.modal.close();
                this.pendingSubmit = true;
                this.$el.closest('form').submit();
            },

            handleSubmit() {
                const select = this.$refs.localAuthSelect;
                if (select && select.value === 'false' && !this.pendingSubmit) {
                    this.step = 1;
                    this.$refs.modal.showModal();
                    return;
                }
                this.$el.submit();
            },
        };
    }
</script>
