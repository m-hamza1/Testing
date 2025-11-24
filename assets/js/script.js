document.addEventListener("DOMContentLoaded", () => {
  const toggleBtn = document.getElementById("toggleBtn");
  const password = document.getElementById("password");
  const forgotLink = document.getElementById("forgotLink");
  const modal = document.getElementById("pwdModal");
  const cancelModal = document.getElementById("cancelModal");
  const resetForm = document.getElementById("resetForm");

  // Toggle password visibility
  toggleBtn.addEventListener("click", () => {
    if (password.type === "password") {
      password.type = "text";
      toggleBtn.textContent = "Hide";
    } else {
      password.type = "password";
      toggleBtn.textContent = "Show";
    }
  });

  // Forgot password modal
  forgotLink.addEventListener("click", () => modal.classList.add("open"));
  cancelModal.addEventListener("click", () => modal.classList.remove("open"));
  modal.addEventListener("click", e => { if (e.target === modal) modal.classList.remove("open"); });
  document.addEventListener("keydown", e => { if (e.key === "Escape") modal.classList.remove("open"); });

  // Reset form simulate
  resetForm.addEventListener("submit", e => {
    e.preventDefault();
    const email = document.getElementById("resetEmail").value.trim();
    if (!email) return alert("Please enter your email.");
    alert(`If an account exists for ${email}, a reset link will be sent.`);
    modal.classList.remove("open");
  });
});
