```php
<?php
require_once 'includes/auth.php';

$title = 'Login | TourCraft';
$bodyClass = 'home auth-page';

$error = '';
$start = 'login';

$old = [
    'name' => '',
    'email' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $mode = ($_POST['mode'] ?? '') === 'signup'
        ? 'signup'
        : 'login';

    $start = $mode;

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    /* ================= SIGN UP ================= */

    if ($mode === 'signup') {

        $name = trim($_POST['name'] ?? '');

        $old = [
            'name' => $name,
            'email' => $email
        ];

        if (
            $name === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {

            $error = 'Please enter your name and a valid email.';

        } elseif (strlen($password) < 6) {

            $error = 'Password must be at least 6 characters.';

        } else {

            try {

                $pdo->prepare(
                    "INSERT INTO users (name, email, password)
                     VALUES (?, ?, ?)"
                )->execute([
                    $name,
                    $email,
                    password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    )
                ]);

                login_user([
                    'user_id' => $pdo->lastInsertId(),
                    'name' => $name,
                    'role' => 'CUSTOMER'
                ]);

                go_after_login();

            } catch (PDOException $ex) {

                $error = $ex->getCode() === '23000'
                    ? 'This email is already registered. Try signing in.'
                    : 'Could not create the account. Please try again.';
            }
        }

    }

    /* ================= LOGIN ================= */

    else {

        $st = $pdo->prepare(
            "SELECT user_id, name, password, role
             FROM users
             WHERE email = ?"
        );

        $st->execute([$email]);

        $user = $st->fetch();

        if (
            $user &&
            check_password(
                $password,
                $user['password']
            )
        ) {

            login_user($user);

            go_after_login();
        }

        $error = 'Wrong email or password.';
    }
}

include 'includes/header.php';
?>

<!-- Auth CSS -->
<link rel="stylesheet" href="assets/css/auth.css?v=5">

<!-- Background -->
<div class="auth-bg" aria-hidden="true">

    <video
        autoplay
        muted
        loop
        playsinline
        preload="auto"
        poster="assets/img/hero.jpg"
    >
        <source
            src="assets/video/hero.mp4"
            type="video/mp4"
        >
    </video>

</div>


<main class="auth">

    <?php if ($error): ?>

        <p
            class="auth-note"
            role="alert"
            style="
                background:#e5484d26;
                border-color:#e5484d99;
            "
        >
            <?= e($error) ?>
        </p>

    <?php endif; ?>


    <div
        class="auth-card"
        id="authCard"
        data-start="<?= e($start) ?>"
    >


        <!-- ================= FORM PANEL ================= -->

        <section class="panel form-panel">


            <!-- ================= LOGIN ================= -->

            <form
                class="state form-login"
                id="loginForm"
                method="post"
                action="login.php"
            >

                <input
                    type="hidden"
                    name="mode"
                    value="login"
                >


                <h1>Welcome Back</h1>

                <p class="sub">
                    Sign in to continue your journey.
                </p>


                <!-- Email -->

                <div class="field">

                    <label for="l-user">
                        Email
                    </label>

                    <input
                        id="l-user"
                        name="email"
                        type="email"
                        autocomplete="email"
                        placeholder="you@example.com"
                        required
                    >

                </div>


                <!-- Login Password -->

                <div class="field">

                    <label for="l-pass">
                        Password
                    </label>


                    <div class="password-wrap">

                        <input
                            id="l-pass"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            placeholder="Your password"
                            required
                        >


                        <button
                            type="button"
                            class="password-toggle"
                            aria-label="Show password"
                            aria-pressed="false"
                        >

                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >

                                <path
                                    d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"
                                />

                                <circle
                                    cx="12"
                                    cy="12"
                                    r="3"
                                />

                                <path
                                    class="eye-slash"
                                    d="M4 4l16 16"
                                />

                            </svg>

                        </button>

                    </div>

                </div>


                <button
                    class="auth-btn"
                    type="submit"
                >
                    Log In
                </button>


                <p class="switch">

                    Don’t have an account?

                    <button
                        type="button"
                        data-mode="signup"
                    >
                        Sign Up
                    </button>

                </p>

            </form>



            <!-- ================= SIGN UP ================= -->

            <form
                class="state form-signup"
                id="signupForm"
                method="post"
                action="login.php"
            >

                <input
                    type="hidden"
                    name="mode"
                    value="signup"
                >


                <h1>Create Account</h1>

                <p class="sub">
                    Join TourCraft and start planning.
                </p>


                <!-- Name -->

                <div class="field">

                    <label for="s-name">
                        Full name
                    </label>

                    <input
                        id="s-name"
                        name="name"
                        type="text"
                        autocomplete="name"
                        placeholder="Your full name"
                        value="<?= e($old['name']) ?>"
                        required
                    >

                </div>


                <!-- Email -->

                <div class="field">

                    <label for="s-email">
                        Email
                    </label>

                    <input
                        id="s-email"
                        name="email"
                        type="email"
                        autocomplete="email"
                        placeholder="you@example.com"
                        value="<?= e($old['email']) ?>"
                        required
                    >

                </div>


                <!-- Signup Password -->

                <div class="field">

                    <label for="s-pass">
                        Password
                    </label>


                    <div class="password-wrap">

                        <input
                            id="s-pass"
                            name="password"
                            type="password"
                            autocomplete="new-password"
                            minlength="6"
                            placeholder="At least 6 characters"
                            required
                        >


                        <button
                            type="button"
                            class="password-toggle"
                            aria-label="Show password"
                            aria-pressed="false"
                        >

                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >

                                <path
                                    d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"
                                />

                                <circle
                                    cx="12"
                                    cy="12"
                                    r="3"
                                />

                                <path
                                    class="eye-slash"
                                    d="M4 4l16 16"
                                />

                            </svg>

                        </button>

                    </div>

                </div>


                <button
                    class="auth-btn"
                    type="submit"
                >
                    Create Account
                </button>


                <p class="switch">

                    Already have an account?

                    <button
                        type="button"
                        data-mode="login"
                    >
                        Sign In
                    </button>

                </p>

            </form>

        </section>



        <!-- ================= WELCOME PANEL ================= -->

        <aside class="panel welcome-panel">

            <div class="state copy-login">

                <h2>
                    Welcome, Folks!
                </h2>

                <p>
                    Let’s get you traveling.
                </p>

            </div>


            <div class="state copy-signup">

                <h2>
                    Ready to Roam?
                </h2>

                <p>
                    Let’s plan something worth remembering.
                </p>

            </div>

        </aside>


    </div>

</main>



<script>

(function () {

    var card =
        document.getElementById('authCard');

    var loginForm =
        document.getElementById('loginForm');

    var signupForm =
        document.getElementById('signupForm');

    var copies =
        card.querySelectorAll(
            '.copy-login, .copy-signup'
        );


    /* ================= LOGIN / SIGNUP SWITCH ================= */

    function setMode(mode, push) {

        var signup = mode === 'signup';

        card.classList.toggle(
            'is-signup',
            signup
        );

        loginForm.inert = signup;

        signupForm.inert = !signup;

        copies[0].setAttribute(
            'aria-hidden',
            signup
        );

        copies[1].setAttribute(
            'aria-hidden',
            !signup
        );

        document.title =
            (signup ? 'Sign Up' : 'Login')
            + ' | TourCraft';


        if (push) {

            history.replaceState(
                null,
                '',
                signup
                    ? '#signup'
                    : '#login'
            );

        }

    }


    card
        .querySelectorAll('[data-mode]')
        .forEach(function (button) {

            button.addEventListener(
                'click',
                function () {

                    setMode(
                        button.dataset.mode,
                        true
                    );

                }
            );

        });


    window.addEventListener(
        'hashchange',
        function () {

            setMode(
                location.hash === '#signup'
                    ? 'signup'
                    : 'login',
                false
            );

        }
    );


    setMode(
        location.hash === '#signup'
            ? 'signup'
            : card.dataset.start,
        false
    );



    /* ================= PASSWORD SHOW / HIDE ================= */

    document
        .querySelectorAll('.password-toggle')
        .forEach(function (button) {

            button.addEventListener(
                'click',
                function () {

                    var wrapper =
                        button.closest(
                            '.password-wrap'
                        );

                    var input =
                        wrapper.querySelector(
                            'input'
                        );

                    var showing =
                        input.type === 'password';


                    input.type =
                        showing
                            ? 'text'
                            : 'password';


                    button.classList.toggle(
                        'showing',
                        showing
                    );


                    button.setAttribute(
                        'aria-pressed',
                        showing
                    );


                    button.setAttribute(
                        'aria-label',
                        showing
                            ? 'Hide password'
                            : 'Show password'
                    );

                }
            );

        });

})();

</script>

</body>
</html>
```