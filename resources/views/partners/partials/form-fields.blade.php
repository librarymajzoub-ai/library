<div class="partner-form-grid">
    <div class="partner-field"><label for="name">Partner name *</label><input class="partner-input" id="name" name="name" required maxlength="255" value="{{ old('name',$partner->name) }}"></div>
    <div class="partner-field"><label for="phone">Phone</label><input class="partner-input" id="phone" name="phone" maxlength="50" value="{{ old('phone',$partner->phone) }}"></div>
    <div class="partner-field"><label for="email">Email</label><input class="partner-input" id="email" type="email" name="email" maxlength="255" value="{{ old('email',$partner->email) }}"></div>
    <div class="partner-field"><label for="address">Address</label><input class="partner-input" id="address" name="address" maxlength="255" value="{{ old('address',$partner->address) }}"></div>
    <div class="partner-field partner-field-full"><label for="notes">Notes</label><textarea class="partner-input" id="notes" name="notes" maxlength="5000">{{ old('notes',$partner->notes) }}</textarea></div>
</div>
