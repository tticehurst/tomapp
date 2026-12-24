document.addEventListener("alpine:init", () => {
    Alpine.data("twoFactorSettings", () => ({
        urls: {},
        token: "",
        confirmed: false,
        enabled: false,
        pending: false,
        password: "",
        code: "",
        qrImage: "",
        secret: "",
        recoveryCodesList: [],
        error: "",
        busy: false,
        disableStep: 1,

        init() {
            this.token = this.$el.dataset.csrfToken;
            this.urls = {
                confirmPassword: this.$el.dataset.confirmPasswordUrl,
                enable: this.$el.dataset.enableUrl,
                confirmTwoFactor: this.$el.dataset.confirmTwoFactorUrl,
                disable: this.$el.dataset.disableUrl,
                qrCode: this.$el.dataset.qrCodeUrl,
                secretKey: this.$el.dataset.secretKeyUrl,
                recoveryCodes: this.$el.dataset.recoveryCodesUrl,
            };
            this.enabled = this.$el.dataset.enabled === "true";
            this.pending = this.$el.dataset.pending === "true";
        },

        csrfToken() {
            const token = this.token;
            if (!token) {
                throw new Error(
                    "The CSRF token is missing. Refresh the page and try again.",
                );
            }
            return token;
        },

        async request(url, method = "GET", data = null) {
            const headers = {
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
                "X-CSRF-TOKEN": this.csrfToken(),
            };
            if (data !== null) headers["Content-Type"] = "application/json";

            const response = await fetch(url, {
                method,
                headers,
                body: data === null ? undefined : JSON.stringify(data),
            });

            if (!response.ok) {
                const payload = await response.json();
                const validationMessage = payload.errors
                    ? Object.values(payload.errors).flat()[0]
                    : null;
                throw new Error(
                    validationMessage ||
                        payload.message ||
                        `Request failed (${response.status}).`,
                );
            }

            return method === "GET" ? response.json() : null;
        },

        async confirmAccess() {
            this.busy = true;
            this.error = "";
            try {
                await this.request(this.urls.confirmPassword, "POST", {
                    password: this.password,
                });
                this.password = "";
                this.confirmed = true;
            } catch (error) {
                this.error = error.message || "Password confirmation failed.";
            } finally {
                this.busy = false;
            }
        },

        async startSetup() {
            this.busy = true;
            this.error = "";
            try {
                // Enabling creates a pending secret; subsequent attempts can reuse it until confirmed or disabled.
                if (!this.pending) {
                    await this.request(this.urls.enable, "POST");
                    this.pending = true;
                }

                const [qr, secret] = await Promise.all([
                    this.request(this.urls.qrCode),
                    this.request(this.urls.secretKey),
                ]);
                this.qrImage = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(qr.svg)}`;
                this.secret = secret.secretKey;
                this.code = "";
                this.$refs.setupModal.showModal();
            } catch (error) {
                this.error =
                    error.message || "Unable to load two-factor setup.";
            } finally {
                this.busy = false;
            }
        },

        async loadRecoveryCodes() {
            const codes = await this.request(this.urls.recoveryCodes);
            if (!Array.isArray(codes) || codes.length === 0) {
                throw new Error(
                    "No recovery codes are available for this account.",
                );
            }
            this.recoveryCodesList = codes;
        },

        async showRecoveryCodes() {
            this.busy = true;
            this.error = "";
            try {
                await this.loadRecoveryCodes();
                this.$refs.codesModal.showModal();
            } catch (error) {
                this.error = error.message || "Unable to load recovery codes.";
            } finally {
                this.busy = false;
            }
        },

        async confirmTwoFactor() {
            this.busy = true;
            this.error = "";
            try {
                await this.request(this.urls.confirmTwoFactor, "POST", {
                    code: this.code,
                });
                this.enabled = true;
                this.pending = false;
                this.$refs.setupModal.close();
                // Recovery codes are shown immediately after confirmation so users can save them before leaving.
                await this.loadRecoveryCodes();
                this.$refs.codesModal.showModal();
            } catch (error) {
                this.error =
                    error.message ||
                    "Unable to confirm two-factor authentication.";
            } finally {
                this.busy = false;
            }
        },

        downloadRecoveryCodes() {
            const rows = [
                "Recovery code",
                ...this.recoveryCodesList.map(
                    (code) => '"' + code.replace(/"/g, '""') + '"',
                ),
            ];
            const csv = rows.join("\r\n");
            const url = URL.createObjectURL(
                new Blob([csv], { type: "text/csv;charset=utf-8" }),
            );
            const link = document.createElement("a");
            link.href = url;
            link.download = "two-factor-recovery-codes.csv";
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
        },

        async disableTwoFactor() {
            this.busy = true;
            this.error = "";
            try {
                await this.request(this.urls.disable, "DELETE");
                this.enabled = false;
                this.pending = false;
                this.disableStep = 1;
                this.$refs.disableModal.close();
            } catch (error) {
                this.error =
                    error.message ||
                    "Unable to disable two-factor authentication.";
            } finally {
                this.busy = false;
            }
        },
    }));
});
