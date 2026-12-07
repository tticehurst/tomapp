<x-card.card>
    <x-slot name="header">Settings</x-slot>
    <div class="m-0 divider"></div>
    <div class="flex flex-col gap-4">
        <form method="POST" action="{{ route('admin.settings.update') }}" x-data="settingsForm()"
            @submit.prevent="handleSubmit">
            @csrf
            @method('PATCH')

            <div class="flex flex-col gap-4">
                @foreach ($settings as $setting)
                    <div class="flex items-center gap-4">
                        <div class="font-semibold w-48">
                            {{ ucfirst(str_replace('_', ' ', $setting->key)) }}
                        </div>
                        <div class="flex-1">
                            @if ($setting->valid_entries)
                                <select name="settings[{{ $setting->key }}]" class="select select-bordered w-full"
                                    @if ($setting->key === 'local_auth_enabled') x-ref="localAuthSelect"
                                        @change="onLocalAuthChange($event)" @endif>
                                    @foreach (json_decode($setting->valid_entries) as $entry)
                                        <option value="{{ $entry }}"
                                            {{ $setting->value == $entry ? 'selected' : '' }}>
                                            {{ ucfirst(str_replace('_', ' ', $entry)) }}
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <input type="text" name="settings[{{ $setting->key }}]"
                                    class="input input-bordered w-full" value="{{ $setting->value }}" />
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary btn-sm">Save Settings</button>
            </div>

            <dialog id="local_auth_modal" class="modal" x-ref="modal">
                <div class="modal-box">
                    <h3 class="text-lg font-bold flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-warning shrink-0" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                        </svg>
                        Disable Local Authentication?
                    </h3>

                    <div x-show="step === 1" x-transition>
                        <p class="py-4 text-sm text-base-content/80">
                            You are about to <strong>disable local authentication</strong>. Users will no longer be able
                            to log in with local credentials.
                            <br><br>
                            Are you sure you want to continue?
                        </p>
                        <div class="modal-action">
                            <button type="button" class="btn btn-ghost" @click="cancelModal">Cancel</button>
                            <button type="button" class="btn btn-warning" @click="step = 2">
                                Yes, continue
                            </button>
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
        }
    }
</script>
