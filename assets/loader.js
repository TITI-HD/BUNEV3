document.querySelector("form").addEventListener("submit", function(){
    const btn = document.querySelector("button");
    btn.innerText = "Chargement...";
    btn.disabled = true;
});