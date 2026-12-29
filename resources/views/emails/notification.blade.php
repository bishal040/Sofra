<!DOCTYPE html>
<html lang="bn">
<head><meta charset="utf-8"><title>{{ $subjectLine }}</title></head>
<body style="font-family: sans-serif; color: #1f2937; line-height: 1.5; padding: 24px;">
    <h2 style="color: #065f46;">সোফরা — খাবার ভাগাভাগি, আশার আলো</h2>
    <h3>{{ $subjectLine }}</h3>
    <p>{{ $bodyText }}</p>
    @if($actionUrl)
        <p><a href="{{ $actionUrl }}" style="display:inline-block;padding:10px 16px;background:#059669;color:#fff;text-decoration:none;border-radius:6px;">সোফরা-তে খুলুন</a></p>
    @endif
    <hr style="border:none;border-top:1px solid #e5e7eb;margin-top:24px;">
    <p style="font-size:12px;color:#6b7280;">আপনি আপনার সোফরা অ্যাকাউন্ট থেকে নোটিফিকেশন পছন্দসমূহ এবং নীরব সময় পরিচালনা করতে পারবেন।</p>
</body>
</html>
