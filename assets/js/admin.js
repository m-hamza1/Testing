// Dropdown toggle
const btn = document.getElementById("dropdownBtn");
const menu = document.getElementById("dropdownMenu");
if(btn){
  btn.addEventListener("click", ()=> {
    menu.style.display = menu.style.display === "block" ? "none" : "block";
  });
  document.addEventListener("click", (e)=>{
    if(!btn.contains(e.target) && !menu.contains(e.target)){
      menu.style.display = "none";
    }
  });
}
function togglePassword() {
  const pass = document.getElementById("password");
  const btn = document.querySelector(".toggle-btn");
  if (pass.type === "password") {
    pass.type = "text";
    btn.textContent = "Hide";
  } else {
    pass.type = "password";
    btn.textContent = "Show";
  }
}