document.getElementById("signupform").addEventListener("submit", function(event){ 

event.preventDefault()

const first_name = document.getElementById("first_name").value
const last_name = document.getElementById("last_name").value
const email = document.getElementById("email").value
const role = document.getElementById("role").value
const password = document.getElementById("password").value

fetch("/api/signup",{
method: "POST",
headers:{"Content-Type":"application/json"},

body: JSON.stringify({
first_name: first_name,
last_name: last_name,
email: email,
role: role,
password: password,
})

})

.then(response => response.json())

.then(data => { console.log(data)

if(data.message === "User created successfully"){
window.location.href = "/login"
}

})

.catch(error => {

console.error("Error:", error)

})

})