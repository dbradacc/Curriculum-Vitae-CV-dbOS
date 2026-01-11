<?php
require_once __DIR__ . '/functions.php';

$user = current_user($pdo);
$profile = $user ? get_or_create_profile($pdo, $user['id']) : null;

$flash_error = flash('error');
$flash_success = flash('success');

$mode = $_GET['mode'] ?? ''; // pentru afișare formulare secundare (register/forgot)
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <title>dbOS – Web Desktop</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link rel="stylesheet" href="assets/css/dbos-core.css" />
  <link rel="stylesheet" href="assets/css/dbos-desktop.css" />
  <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
</head>

<body class="<?= $user ? 'mode-desktop' : 'mode-boot' ?>">
  <?php if ($flash_error): ?>
    <div class="flash flash-error"><?= htmlspecialchars($flash_error) ?></div>
  <?php endif; ?>
  <?php if ($flash_success): ?>
    <div class="flash flash-success"><?= htmlspecialchars($flash_success) ?></div>
  <?php endif; ?>

  <!-- BOOT SCREEN (dbOS) -->
  <section id="boot-screen">
    <div class="boot-box">
      <div class="boot-logo">dbOS</div>
      <div class="boot-subtitle">Starting your web desktop...</div>
      <div class="boot-progress">
        <div class="boot-progress-track">
          <div class="boot-progress-bar"></div>
        </div>
      </div>
      <p class="boot-tip">Tip: Double-click desktop icons to open windows.</p>
    </div>
  </section>

  <!-- LOGIN / REGISTER / FORGOT (dbOS style) -->
  <section id="login-screen">
    <div class="login-panel">
      <div class="login-title">Welcome to dbOS</div>

      <?php if ($mode === 'register'): ?>
        <h2 style="margin-bottom:8px;font-size:0.95rem;">Create an account</h2>
        <form method="POST" action="register.php">
          <label class="login-label">Username
            <input class="login-input" type="text" name="username" required>
          </label>
          <label class="login-label">Email
            <input class="login-input" type="email" name="email" required>
          </label>
          <label class="login-label">Password
            <input class="login-input" type="password" name="password" required>
          </label>
          <label class="login-label">Confirm password
            <input class="login-input" type="password" name="password_confirm" required>
          </label>
          <button class="login-button" type="submit">Create account</button>
        </form>
        <p class="login-hint">
          Ai deja cont? <a href="index.php" style="color:#fff;text-decoration:underline;">Log in</a>
        </p>

      <?php elseif ($mode === 'forgot'): ?>
        <h2 style="margin-bottom:8px;font-size:0.95rem;">Reset password</h2>
        <form method="POST" action="forgot_password.php">
          <label class="login-label">Email
            <input class="login-input" type="email" name="email" required>
          </label>
          <button class="login-button" type="submit">Send reset link</button>
        </form>
        <p class="login-hint">
          Ți-ai amintit parola?
          <a href="index.php" style="color:#fff;text-decoration:underline;">Înapoi la log in</a>
        </p>

      <?php else: ?>
        <div class="login-avatar">
          <?= $user ? htmlspecialchars(substr($user['username'], 0, 1)) : 'd' ?>
        </div>
        <div class="login-username">dbOS user</div>

        <form method="POST" action="login.php">
          <label class="login-label">Email or username
            <input class="login-input" type="text" name="email_or_username" id="login-username" required>
          </label>
          <label class="login-label">Password
            <input class="login-input" type="password" name="password" required>
          </label>
          <button class="login-button" id="login-submit" type="submit">Log in</button>
        </form>
        <p class="login-hint">
          <a href="index.php?mode=register" style="color:#fff;text-decoration:underline;">Create account</a> ·
          <a href="index.php?mode=forgot" style="color:#fff;text-decoration:underline;">Forgot password?</a>
        </p>
      <?php endif; ?>

      <div style="margin-top:10px;font-size:0.75rem;opacity:.8;">
        <button type="button" id="login-restart" class="small-os-btn">Restart dbOS</button>
        <button type="button" id="login-shutdown" class="small-os-btn">Shutdown</button>
      </div>
    </div>
    </div>
    <script>
      $(function () {
        $("#login-username").autocomplete({
          source: "api/search_users.php",
          minLength: 1
        });
      });
    </script>
  </section>

  <?php if ($user && $profile): ?>
    <!-- DESKTOP dbOS -->
    <main id="desktop">
      <!-- Desktop icons -->
      <ul id="desktop-icons">
        <li class="desktop-icon" data-window="win-about">
          <div class="desktop-icon-image">
            <img src="assets/img/icons/about.png" alt=""
              style="width:100%;height:100%;border-radius:inherit;object-fit:cover;">
          </div>
          <span class="desktop-icon-label">About Me</span>
        </li>

        <li class="desktop-icon" data-window="win-projects">
          <div class="desktop-icon-image">
            <img src="assets/img/icons/projects.png" alt=""
              style="width:100%;height:100%;border-radius:inherit;object-fit:cover;">
          </div>
          <span class="desktop-icon-label">Projects</span>
        </li>

        <li class="desktop-icon" data-window="win-contact">
          <div class="desktop-icon-image">
            <img src="assets/img/icons/contact.png" alt=""
              style="width:100%;height:100%;border-radius:inherit;object-fit:cover;">
          </div>
          <span class="desktop-icon-label">Contact</span>
        </li>

        <!-- Map icon -->
        <li class="desktop-icon">
          <a href="map.php" style="text-decoration:none;color:inherit;">
            <div class="desktop-icon-image">
              <img src="assets/img/icons/map.png" alt="Map"
                style="width:100%;height:100%;border-radius:inherit;object-fit:cover;">
            </div>
            <span class="desktop-icon-label">Travel Map</span>
          </a>
        </li>

        <!-- CV file icon – real PDF or Upload -->
        <li class="desktop-icon" <?php
        $cv = cv_url($profile);
        $cvName = !empty($profile['cv_original_name']) ? htmlspecialchars($profile['cv_original_name']) : 'My CV.pdf';
        // If loaded from root, use generic name
        if ($cv === 'cv.pdf')
          $cvName = 'cv.pdf';
        ?>   <?php if ($cv): ?> data-window="win-cv-viewer"
            onclick="document.getElementById('cv-iframe').src='<?= htmlspecialchars($cv, ENT_QUOTES) ?>'; document.getElementById('cv-viewer-title').textContent='<?= htmlspecialchars($cvName, ENT_QUOTES) ?> - PDF Reader';"
          <?php else: ?> data-window="win-cv-upload" <?php endif; ?>>
          <div class="desktop-icon-image">
            <img src="assets/img/icons/pdf.png" alt="CV"
              style="width:100%;height:100%;border-radius:inherit;object-fit:cover;">
          </div>
          <span class="desktop-icon-label"><?= $cv ? $cvName : 'Upload CV' ?></span>
        </li>

        <!-- Settings icon -->
        <li class="desktop-icon" data-window="win-settings">
          <div class="desktop-icon-image">
            <img src="assets/img/icons/settings.png" alt=""
              style="width:100%;height:100%;border-radius:inherit;object-fit:cover;">
          </div>
          <span class="desktop-icon-label">Profile Settings</span>
        </li>
      </ul>

      <!-- WINDOWS LAYER -->
      <section id="desktop-windows">

        <!-- About -->
        <article class="window" id="win-about" data-title="About Me">
          <header class="window-header">
            <div class="window-header-left">
              <span class="window-icon"></span>
              <span class="window-title">About Me</span>
            </div>
            <div class="window-controls">
              <button class="window-btn btn-min">_</button>
              <button class="window-btn btn-max">▢</button>
              <button class="window-btn btn-close">✕</button>
            </div>
          </header>
          <div class="window-body">
            <?= nl2br(htmlspecialchars($profile['about_me'] ?: 'No About content yet. Edit it in Profile Settings.')) ?>
          </div>
          <footer class="window-status-bar">dbOS · About window</footer>
          <div class="window-resize-handle"></div>
        </article>

        <!-- Projects -->
        <article class="window" id="win-projects" data-title="Projects">
          <header class="window-header">
            <div class="window-header-left">
              <span class="window-icon"></span>
              <span class="window-title">Projects</span>
            </div>
            <div class="window-controls">
              <button class="window-btn btn-min">_</button>
              <button class="window-btn btn-max">▢</button>
              <button class="window-btn btn-close">✕</button>
            </div>
          </header>
          <div class="window-body">
            <?= nl2br(htmlspecialchars($profile['projects'] ?: 'No projects added yet. Edit them in Profile Settings.')) ?>
          </div>
          <footer class="window-status-bar">dbOS · Projects window</footer>
          <div class="window-resize-handle"></div>
        </article>

        <!-- Contact -->
        <article class="window" id="win-contact" data-title="Contact">
          <header class="window-header">
            <div class="window-header-left">
              <span class="window-icon"></span>
              <span class="window-title">Contact</span>
            </div>
            <div class="window-controls">
              <button class="window-btn btn-min">_</button>
              <button class="window-btn btn-max">▢</button>
              <button class="window-btn btn-close">✕</button>
            </div>
          </header>
          <div class="window-body">
            <p><strong>Email:</strong> <?= htmlspecialchars($profile['contact_email'] ?: 'not set') ?></p>
            <p><strong>Phone:</strong> <?= htmlspecialchars($profile['contact_phone'] ?: 'not set') ?></p>
            <?php if (!empty($profile['contact_extra'])): ?>
              <p><?= nl2br(htmlspecialchars($profile['contact_extra'])) ?></p>
            <?php endif; ?>
          </div>
          <footer class="window-status-bar">dbOS · Contact window</footer>
          <div class="window-resize-handle"></div>
        </article>

        <!-- Settings / Edit profile -->
        <article class="window" id="win-settings" data-title="Profile Settings">
          <header class="window-header">
            <div class="window-header-left">
              <span class="window-icon"></span>
              <span class="window-title">Profile Settings</span>
            </div>
            <div class="window-controls">
              <button class="window-btn btn-min">_</button>
              <button class="window-btn btn-max">▢</button>
              <button class="window-btn btn-close">✕</button>
            </div>
          </header>
          <div class="window-body">
            <h1>Profile content</h1>
            <form method="POST" action="api/update_profile.php" enctype="multipart/form-data" class="settings-form">
              <label>About Me
                <textarea name="about_me" rows="4"><?= htmlspecialchars($profile['about_me']) ?></textarea>
              </label>

              <label>Projects (text / bullets)
                <textarea name="projects" rows="4"><?= htmlspecialchars($profile['projects']) ?></textarea>
              </label>

              <label>Contact email
                <input type="email" name="contact_email" value="<?= htmlspecialchars($profile['contact_email']) ?>">
              </label>

              <label>Contact phone
                <input type="text" name="contact_phone" value="<?= htmlspecialchars($profile['contact_phone']) ?>">
              </label>

              <label>Extra contact info
                <textarea name="contact_extra" rows="2"><?= htmlspecialchars($profile['contact_extra']) ?></textarea>
              </label>

              <h2>Social links</h2>
              <label>Instagram
                <input type="url" name="instagram_url" value="<?= htmlspecialchars($profile['instagram_url']) ?>">
              </label>
              <label>GitHub
                <input type="url" name="github_url" value="<?= htmlspecialchars($profile['github_url']) ?>">
              </label>
              <label>LinkedIn
                <input type="url" name="linkedin_url" value="<?= htmlspecialchars($profile['linkedin_url']) ?>">
              </label>

              <h2>CV (PDF)</h2>
              <?php if ($cv): ?>
                <p>Current CV:
                  <a href="<?= htmlspecialchars($cv) ?>" target="_blank">Open</a>
                </p>
              <?php endif; ?>
              <input type="file" name="cv_pdf" accept="application/pdf">

              <button type="submit" class="login-button" style="margin-top:10px;">Save profile</button>
            </form>

            <h2 style="margin-top:14px;">Avatar</h2>
            <form method="POST" action="api/upload_avatar.php" enctype="multipart/form-data">
              <p>Current avatar:</p>
              <img src="<?= avatar_url($user) ?>" alt="Avatar"
                style="width:64px;height:64px;border-radius:16px;margin-bottom:6px;">
              <input type="file" name="avatar" accept="image/png,image/jpeg">
              <button type="submit" class="login-button" style="margin-top:6px;">Update avatar</button>
            </form>

          </div>
          </div>
          <footer class="window-status-bar">dbOS · Profile Settings</footer>
          <div class="window-resize-handle"></div>
        </article>

        <!-- CV Upload Window -->
        <article class="window" id="win-cv-upload" data-title="Upload CV">
          <header class="window-header">
            <div class="window-header-left">
              <span class="window-icon"></span>
              <span class="window-title">Upload CV</span>
            </div>
            <div class="window-controls">
              <button class="window-btn btn-min">_</button>
              <button class="window-btn btn-close">✕</button>
            </div>
          </header>
          <div class="window-body">
            <h3>Select PDF File</h3>
            <p style="font-size:0.9rem;margin-bottom:15px;">Select your CV (PDF) to upload to your desktop.</p>
            <form method="POST" action="api/upload_cv.php" enctype="multipart/form-data">
              <input type="file" name="cv_file" accept=".pdf" required style="margin-bottom:20px;width:100%;">
              <button type="submit" class="login-button">Upload & Save</button>
            </form>
          </div>
          <footer class="window-status-bar">File Upload Manager</footer>
          <div class="window-resize-handle"></div>
        </article>

        <!-- CV Viewer Window -->
        <article class="window" id="win-cv-viewer" data-title="CV Viewer" style="width:800px;height:600px;">
          <header class="window-header" style="flex-shrink:0;">
            <div class="window-header-left">
              <span class="window-icon"></span>
              <span class="window-title" id="cv-viewer-title">CV Viewer</span>
            </div>
            <div class="window-controls">
              <button class="window-btn btn-min">_</button>
              <button class="window-btn btn-max">▢</button>
              <button class="window-btn btn-close">✕</button>
            </div>
          </header>
          <div class="window-body cv-viewer-body">
            <iframe id="cv-iframe" src="" class="cv-viewer-iframe"></iframe>
          </div>
          <div class="window-resize-handle"></div>
        </article>

      </section>

      <!-- TASKBAR -->
      <footer id="taskbar">
        <button id="start-button" class="start-button">
          <span class="start-button-logo"></span>
          <span class="start-button-text">dbOS</span>
        </button>

        <div id="taskbar-apps"></div>

        <div id="taskbar-tray">
          <span id="taskbar-clock"></span>
        </div>
      </footer>

      <!-- START MENU (dbOS style, XP-inspired) -->
      <nav id="start-menu" class="start-menu">
        <div class="start-menu-inner">
          <header class="start-menu-header">
            <img src="<?= avatar_url($user) ?>" alt="User avatar" class="start-menu-avatar">
            <div>
              <div class="start-menu-user"><?= htmlspecialchars($user['username']) ?></div>
              <div class="start-menu-user-sub">dbOS user</div>
            </div>
          </header>

          <div class="start-menu-body">
            <div class="start-menu-left">
              <button class="start-menu-item" data-window="win-projects">
                <span class="start-menu-icon"></span>
                <span class="start-menu-label">
                  My Projects
                  <small>View my work</small>
                </span>
              </button>
              <button class="start-menu-item" data-window="win-contact">
                <span class="start-menu-icon"></span>
                <span class="start-menu-label">
                  Contact Me
                  <small>Send me a message</small>
                </span>
              </button>
              <button class="start-menu-item" data-window="win-about">
                <span class="start-menu-icon"></span>
                <span class="start-menu-label">
                  About Me
                  <small>Who I am</small>
                </span>
              </button>
              <button class="start-menu-item" data-window="win-settings">
                <span class="start-menu-icon"></span>
                <span class="start-menu-label">
                  Profile Settings
                  <small>Edit content</small>
                </span>
              </button>

              <div class="start-menu-all-programs">
                <span>All Programs</span>
              </div>
            </div>

            <div class="start-menu-right">
              <?php if (!empty($profile['instagram_url'])): ?>
                <a class="start-menu-link" href="<?= htmlspecialchars($profile['instagram_url']) ?>"
                  target="_blank">Instagram</a>
              <?php endif; ?>
              <?php if (!empty($profile['github_url'])): ?>
                <a class="start-menu-link" href="<?= htmlspecialchars($profile['github_url']) ?>" target="_blank">GitHub</a>
              <?php endif; ?>
              <?php if (!empty($profile['linkedin_url'])): ?>
                <a class="start-menu-link" href="<?= htmlspecialchars($profile['linkedin_url']) ?>"
                  target="_blank">LinkedIn</a>
              <?php endif; ?>
              <?php if ($cv): ?>
                <a class="start-menu-link" href="<?= htmlspecialchars($cv) ?>" target="_blank">My CV (PDF)</a>
              <?php endif; ?>

              <span class="start-menu-link disabled">Recently used</span>
              <span class="start-menu-link disabled">Command Prompt</span>
              <span class="start-menu-link disabled">Image Viewer</span>
            </div>
          </div>

          <footer class="start-menu-footer">
            <a href="logout.php" class="start-menu-footer-btn">Log Off</a>
            <button type="button" id="start-restart" class="start-menu-footer-btn">Restart</button>
            <button type="button" id="start-shutdown" class="start-menu-footer-btn">Shut Down</button>
          </footer>
        </div>
      </nav>
    </main>
  <?php endif; ?>

  <script src="assets/js/windowManager.js"></script>
  <script src="assets/js/dbos-app.js"></script>
  <script src="assets/js/desktopIcons.js"></script>
  <script src="assets/js/profileDraft.js"></script>
</body>

</html>