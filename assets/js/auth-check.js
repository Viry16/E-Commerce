function checkAuth() {
  if (!isLoggedIn()) {
    showAuthPopup();
  }
}

function isLoggedIn() {
  // Check if user has valid session/token
  // Return true if logged in, false otherwise
  return sessionStorage.getItem("user") !== null;
}

function showAuthPopup() {
  const popup = document.createElement("div");
  popup.className = "auth-popup";
  popup.innerHTML = `
        <div class="auth-popup-content">
            <h2>Anda Belum Login</h2>
            <p>Silahkan login atau buat akun terlebih dahulu untuk melanjutkan</p>
            <div class="auth-buttons">
                <button onclick="location.href='login.php'">Login</button>
                <button onclick="location.href='register.php'">Daftar</button>
            </div>
            <button class="close-btn" onclick="closeAuthPopup()">×</button>
        </div>
    `;
  document.body.appendChild(popup);
}

function closeAuthPopup() {
  const popup = document.querySelector(".auth-popup");
  if (popup) {
    popup.remove();
  }
}
