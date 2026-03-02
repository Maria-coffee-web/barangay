<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resident Verification - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        
        body {
            background: linear-gradient(135deg, #667a4c 0%, #556B2F 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }
        
        .verify-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 32px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 480px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
        }
        
        .card-header {
            padding: 40px 30px 20px;
            text-align: center;
        }
        
        .logo-wrapper {
            background: white;
            border-radius: 50%;
            width: 80px;
            height: 80px;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 3px solid #556B2F;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .logo-wrapper img {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        h1 {
            color: #1f2937;
            font-size: 24px;
            font-weight: 700;
        }
        
        .subtitle {
            color: #6b7280;
            font-size: 14px;
        }
        
        .role-badge {
            background: rgba(85, 107, 47, 0.1);
            border: 1px solid rgba(85, 107, 47, 0.2);
            color: #556B2F;
            padding: 8px 20px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 15px;
        }
        
        .card-body {
            padding: 30px;
        }
        
        .email-container {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 50px;
            padding: 12px 20px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .email-container i {
            color: #556B2F;
        }
        
        .email-container span {
            color: #1f2937;
            font-weight: 600;
        }
        
        .otp-container {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-bottom: 30px;
        }
        
        .otp-input {
            width: 3.5rem;
            height: 3.5rem;
            text-align: center;
            font-size: 1.5rem;
            font-weight: 700;
            background: white;
            border: 2px solid #e5e7eb;
            border-radius: 16px;
            color: #1f2937;
            transition: all 0.2s;
        }
        
        .otp-input:focus {
            border-color: #556B2F;
            outline: none;
            box-shadow: 0 0 0 4px rgba(85, 107, 47, 0.1);
        }
        
        .message {
            padding: 16px;
            border-radius: 16px;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        
        .message-error {
            background: #FEE2E2;
            border: 1px solid #FECACA;
            color: #991B1B;
        }
        
        .message-success {
            background: #D1FAE5;
            border: 1px solid #A7F3D0;
            color: #065F46;
        }
        
        .btn-primary {
            width: 100%;
            background: #556B2F;
            color: white;
            padding: 16px 24px;
            border: none;
            border-radius: 30px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 20px;
            box-shadow: 0 10px 20px -10px #556B2F;
        }
        
        .btn-primary:hover {
            background: #6B8E23;
            transform: translateY(-2px);
        }
        
        .resend-section {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
        }
        
        .resend-section p {
            color: #6b7280;
            font-size: 14px;
            margin-bottom: 15px;
        }
        
        .btn-resend {
            background: none;
            border: 2px solid #556B2F;
            color: #556B2F;
            padding: 12px 30px;
            border-radius: 30px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-resend:hover {
            background: #556B2F;
            color: white;
            transform: translateY(-2px);
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: white;
            text-decoration: none;
            transition: all 0.2s;
            margin-bottom: 16px;
            padding: 8px 16px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(5px);
            border-radius: 30px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .back-link:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateX(-5px);
        }
        
        .card-footer {
            padding: 20px 30px 30px;
            text-align: center;
            border-top: 1px solid #e5e7eb;
        }
        
        .security-note {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 20px;
            background: #f9fafb;
            border-radius: 30px;
            font-size: 12px;
            color: #6b7280;
            border: 1px solid #e5e7eb;
        }
    </style>
</head>
<body>
    <div class="w-full max-w-md">
        <a href="login.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Login
        </a>
        
        <div class="verify-card">
            <div class="card-header">
                <div class="logo-wrapper">
                    <img src="../assets/images/logo.jpg" alt="Logo">
                </div>
                <h1>Resident Verification</h1>
                <p class="subtitle">Enter the 6-digit code sent to your email</p>
                <div class="role-badge">
                    <i class="fas fa-user"></i> Resident
                </div>
            </div>
            
            <div class="card-body">
                <div class="email-container">
                    <i class="fas fa-envelope"></i>
                    <span><?php echo htmlspecialchars($email); ?></span>
                </div>
                
                <?php if ($error): ?>
                <div class="message message-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                <div class="message message-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
                <?php endif; ?>
                
                <form method="POST" id="otpForm">
                    <div class="otp-container">
                        <?php for($i=1; $i<=6; $i++): ?>
                        <input type="text" name="otp_<?php echo $i; ?>" maxlength="1" 
                               class="otp-input" 
                               onkeyup="moveToNext(this, this.nextElementSibling)"
                               onkeydown="handleBackspace(this, event)"
                               oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                               <?php echo $i==1 ? 'autofocus' : ''; ?> required>
                        <?php endfor; ?>
                    </div>
                    
                    <input type="hidden" name="verify" value="1">
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-check-circle"></i> Verify Code
                    </button>
                </form>
                
                <div class="resend-section">
                    <p>Didn't receive the code?</p>
                    <form method="POST">
                        <input type="hidden" name="resend" value="1">
                        <button type="submit" class="btn-resend">
                            <i class="fas fa-redo-alt"></i> Resend Code
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="card-footer">
                <div class="security-note">
                    <i class="fas fa-shield-alt"></i> Secure 2-Factor Authentication
                </div>
            </div>
        </div>
    </div>
    
    <script>
    function moveToNext(current, next) {
        if (current.value.length === 1 && next && next.classList.contains('otp-input')) {
            next.focus();
        }
    }
    
    function handleBackspace(current, event) {
        if (event.key === 'Backspace' && current.value.length === 0) {
            const prev = current.previousElementSibling;
            if (prev && prev.classList.contains('otp-input')) {
                prev.focus();
            }
        }
    }
    </script>
</body>
</html>