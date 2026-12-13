<div style="font-family: Inter, Arial, sans-serif; color: #0B1F2A; line-height: 1.5;">
    <h2 style="color: #0E4A3A;">New REMP Contact Inquiry</h2>
    <p><strong>Name:</strong> {{ $senderName }}</p>
    <p><strong>Email:</strong> {{ $senderEmail }}</p>
    <p><strong>Organisation:</strong> {{ $organisation }}</p>
    @if($stateName)
        <p><strong>State / Scope:</strong> {{ $stateName }}</p>
    @endif
    <hr style="border: 0; border-top: 1px solid #E5E0D5; margin: 16px 0;">
    <p style="white-space: pre-line;">{{ $messageBody }}</p>
</div>
