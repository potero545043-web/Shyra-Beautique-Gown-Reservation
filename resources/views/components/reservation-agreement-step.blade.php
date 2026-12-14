<section class="sb-flow-step">
    <span class="sb-kicker">STEP 3</span>
    <h2>Rental agreement &amp; ID custody</h2>
    <p class="sb-form-intro">This agreement covers all {{ $gownCount }}
        gown{{ $gownCount === 1 ? '' : 's' }} in this reservation. Upload a clear photo of your valid government-issued ID
        and a separate selfie showing your face. Staff manually compare the two images; do not hold your ID beside your face.
        You must also bring the physical ID to pickup for secure custody.</p>

    <div class="space-y-4" data-identity-uploads>
        <label class="sb-agreement-id-upload">Government-Issued ID
            <input type="file" name="government_id" accept="image/jpeg,image/png,image/webp" capture="environment" required
                data-identity-image-input="id">
            <small class="sb-field-hint">JPG, PNG or WEBP, up to 4 MB. Camera capture is available on supported devices; you can also choose a file.</small>
            <span class="mt-2 block text-sm" data-identity-file-name="id"></span>
            <img class="mt-2 hidden max-h-56 rounded-lg border object-contain" alt="Government-issued ID preview" data-identity-preview="id">
        </label>
        @error('government_id')<small class="sb-check-error">{{ $message }}</small>@enderror

        @if(auth()->user()?->role === 'customer')
            <label class="sb-agreement-id-upload">Customer Selfie
                <input type="file" name="customer_selfie" accept="image/jpeg,image/png" capture="user" required
                    data-identity-image-input="selfie">
                <small class="sb-field-hint">A clear, recent selfie showing your face, JPG or PNG, up to 4 MB. Keep it separate from the ID photo.</small>
                <span class="mt-2 block text-sm" data-identity-file-name="selfie"></span>
                <img class="mt-2 hidden max-h-56 rounded-lg border object-contain" alt="Customer selfie preview" data-identity-preview="selfie">
            </label>
            @error('customer_selfie')<small class="sb-check-error">{{ $message }}</small>@enderror

            <div class="rounded-lg border border-[#eadfce] bg-white/60 p-4 text-sm">
                <b>Privacy notice</b>
                <p class="mt-1">We collect these images only to manually verify that the reservation customer reasonably matches the ID photo. They are stored privately and can only be viewed by authorized owner or staff reviewers. Selfies are securely deleted {{ config('reservation_verification.selfie_retention_days', 365) }} days after reservation submission. Images are not used for automated face recognition or other purposes.</p>
                <label class="mt-3 flex items-start gap-2"><input class="mt-1" type="checkbox" name="identity_consent" value="1" required @checked(old('identity_consent'))>
                    <span>I understand why my ID and selfie are collected and consent to their secure storage and manual identity review.</span>
                </label>
                @error('identity_consent')<small class="sb-check-error">{{ $message }}</small>@enderror
            </div>
        @endif
    </div>

    <script>
        document.querySelectorAll('[data-identity-uploads]').forEach(group => {
            group.querySelectorAll('[data-identity-image-input]').forEach(input => {
                input.addEventListener('change', () => {
                    const kind = input.dataset.identityImageInput;
                    const preview = group.querySelector(`[data-identity-preview="${kind}"]`);
                    const fileName = group.querySelector(`[data-identity-file-name="${kind}"]`);
                    if (preview.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
                    const file = input.files && input.files[0];
                    if (!file) {
                        preview.removeAttribute('src');
                        preview.classList.add('hidden');
                        fileName.textContent = '';
                        return;
                    }
                    preview.dataset.objectUrl = URL.createObjectURL(file);
                    preview.src = preview.dataset.objectUrl;
                    preview.classList.remove('hidden');
                    fileName.textContent = `${file.name} · Select another file above to replace it.`;
                });
            });
        });
    </script>

    <div class="sb-agreement-key-details" aria-label="Key rental details">
        <div><span>Gowns</span><b>{{ $gownCount }} piece{{ $gownCount === 1 ? '' : 's' }}</b></div>
        <div><span>Rental period</span><b>Up to {{ $maxRentalDays }} days</b></div>
        <div><span>Pickup</span><b>In person</b></div>
        <div><span>ID required</span><b>Valid government-issued ID</b></div>
        <div><span>Late fee</span><b>₱{{ number_format($lateFeePerDay, 2) }} per day</b></div>
    </div>

    <details class="sb-agreement">
        <summary><b>View full rental terms</b><span aria-hidden="true">VIEW</span></summary>
        <ol>
            <li><b>Rental duration.</b> Gowns may be rented for up to {{ $maxRentalDays }} days from pickup and must
                be returned by the agreed return date.</li>
            <li><b>ID custody.</b> The renter must present the same valid physical government-issued ID at pickup.
                The shop securely holds it and returns it after all gowns are returned.</li>
            <li><b>Late returns.</b> A late fee of ₱{{ number_format($lateFeePerDay, 2) }} accrues for every late day.</li>
            <li><b>Condition and damage.</b> Staff inspect gowns at return. The renter is responsible for damage or
                loss under the rental terms.</li>
            <li><b>Cancellation.</b> Reservation requests may be cancelled before staff approval. A verified down
                payment becomes non-refundable after confirmation.</li>
            <li><b>Availability.</b> The request is subject to staff approval and a final availability check.</li>
        </ol>
    </details>

    <div class="sb-agreement-checks">
        <label class="sb-agreement-check">
            <input type="checkbox" name="agreement_accepted" value="1" required @checked(old('agreement_accepted'))>
            <span>I have read and agree to the rental terms and ID custody requirements for this reservation.</span>
        </label>
        @error('agreement_accepted')<small class="sb-check-error">{{ $message }}</small>@enderror
    </div>
</section>
