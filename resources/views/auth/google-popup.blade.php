{{-- Shown in the Google sign-in popup (opened from CPSU ONE's in-app tab) once sign-in succeeded. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    @include('layouts._head')
</head>
<body>
<main class="auth-form-wrap" style="min-height:100vh">
    <div class="auth-form" style="text-align:center">
        <div class="eyebrow">CPSU · Online Accreditation System</div>
        <h2>You're signed in</h2>
        <p class="sub">This window closes by itself. If it stays open, close it and go back to CPSU ONE.</p>
        <a class="btn btn-primary" href="{{ $to }}">Continue here instead</a>
    </div>
</main>
<script>
(function () {
    var to = @json($to);
    // The waiting login page listens on this channel and also polls, so it moves on even
    // if Google's pages cut the link back to the window that opened this popup.
    try { new BroadcastChannel('oas-auth').postMessage('signed-in'); } catch (e) {}
    try { if (window.opener && !window.opener.closed) window.opener.location.href = to; } catch (e) {}
    setTimeout(function () { window.close(); }, 400);
})();
</script>
</body>
</html>
