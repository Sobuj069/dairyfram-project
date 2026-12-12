<x-filament-panels::page>
    <div class="h-stack">
        <div class="h-card h-card-pad" style="max-width:640px">
            <form wire:submit="lookupTag" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
                <div style="flex:1;min-width:200px">
                    <label class="h-mono-label" style="display:block">{{ __('Animal Tag No. or QR URL') }}</label>
                    <input type="text" wire:model="tagQuery" placeholder="COW-001" required class="h-input" style="width:100%" autofocus />
                </div>
                <button type="submit" class="h-btn-primary">{{ __('Open Profile') }}</button>
                <a href="{{ route('animals.qr-sheet') }}" target="_blank" class="h-input" style="margin-top:0;padding:8px 14px;text-decoration:none">
                    {{ __('Print QR Sheet') }}
                </a>
            </form>

            <div style="margin-top:18px;border-top:1px solid var(--h-line);padding-top:14px"
                 x-data="{
                    scanning: false,
                    supported: ('BarcodeDetector' in window),
                    statusMsg: '',
                    stream: null,
                    async startScan() {
                        if (!this.supported || !navigator.mediaDevices?.getUserMedia) {
                            this.statusMsg = '{{ __('Camera QR scanning requires a supported mobile browser; enter Tag No. above.') }}';
                            return;
                        }
                        try {
                            this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                            this.$refs.video.srcObject = this.stream;
                            await this.$refs.video.play();
                            this.scanning = true;
                            const detector = new BarcodeDetector({ formats: ['qr_code'] });
                            const tick = async () => {
                                if (!this.scanning) return;
                                try {
                                    const codes = await detector.detect(this.$refs.video);
                                    if (codes.length > 0 && codes[0].rawValue) {
                                        this.stopScan();
                                        $wire.set('tagQuery', codes[0].rawValue);
                                        $wire.call('lookupTag');
                                        return;
                                    }
                                } catch (e) {}
                                requestAnimationFrame(tick);
                            };
                            requestAnimationFrame(tick);
                        } catch (err) {
                            this.statusMsg = err.message || 'Camera permission denied';
                        }
                    },
                    stopScan() {
                        this.scanning = false;
                        if (this.stream) {
                            this.stream.getTracks().forEach(t => t.stop());
                            this.stream = null;
                        }
                    }
                 }"
                 x-on:livewire:navigating.window="stopScan()">
                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                    <button type="button" x-show="!scanning" x-on:click="startScan()" class="h-btn-primary">
                        {{ __('Start Camera Scanner') }}
                    </button>
                    <button type="button" x-show="scanning" x-cloak x-on:click="stopScan()" class="h-input" style="margin-top:0">
                        {{ __('Stop Camera') }}
                    </button>
                    <span x-text="statusMsg" style="font-size:13px;color:var(--h-ink-3)"></span>
                </div>
                <video x-ref="video" x-show="scanning" x-cloak playsinline style="margin-top:12px;width:100%;max-width:420px;border-radius:10px;border:1px solid var(--h-line)"></video>
            </div>
        </div>
    </div>
</x-filament-panels::page>
