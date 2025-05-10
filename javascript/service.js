
//Elements
const buttonSumbit = document.getElementById("submitButton");
const form = document.getElementById("serviceInformation");


function validationForms(event){
    event.preventDefault();
    
    const title = form.querySelector('input[name="title"]').value.trim();
    const description = form.querySelector('textarea[name="description"]').value.trim();
    const category = form.querySelector('input[name="category"]:checked');

    const forms = new FormData(form);

    fetch(
        "../controller/serviceController.php",
        {
            method: "POST",
            body: forms,
        }

    ).then(response => response.text())
    .then(data => {
        console.log("Resposta do servidor:", data);
        document.body.innerHTML += `<div>${data}</div>`; 
    }).catch(error => console.error("Erro ao enviar o formulário:", error));
}


buttonSumbit.addEventListener("click",validationForms);




