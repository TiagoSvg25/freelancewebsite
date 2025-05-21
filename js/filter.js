/*
function handleClickedCategory(categoryName, isLoggedIn) {
    if (isLoggedIn) {
        const formData = new FormData();
        formData.append('category', categoryName);
        fetch('../controller/filterController.php', {
            method: 'POST',
            body: formData,
        })
        .then(response => response.text())
        .then(data => {
            try {
                const jsonData = JSON.parse(data);
                console.log("Resposta JSON:", jsonData); // Para depuração

                if (jsonData.success) {
                    window.location.href = `../pages/filter.php?category=${encodeURIComponent(categoryName)}`;
                } else {
                    console.error('Erro no servidor:', jsonData.message);
                }
            } catch (error) {
                console.error('Erro ao processar JSON:', error);
                console.log('Resposta recebida:', data);
            }
        })
        .catch(error => console.error('Erro na requisição AJAX:', error));
    } else {
        openAuthPopup('login');
    }
}

window.handleClickedCategory = handleClickedCategory;*/


const filterToggle = document.getElementById("filterToggle");
const filterForm = document.getElementById("filterForm");

filterToggle.addEventListener("click", () => {
    filterForm.classList.toggle("active");
});



filterForm.addEventListener("submit", function(event) {
    event.preventDefault();

    const form = event.target;

    let max = form.max.value.trim();
    let minRating = form.rat.value.trim();
    let minOrders = form.ord.value.trim();

    let hasError = false;

    if (form.max.nextElementSibling) {
        form.max.nextElementSibling.textContent = '';
    }
    if (form.rat.nextElementSibling) {
        form.rat.nextElementSibling.textContent = '';
    }
    if (form.ord.nextElementSibling) {
        form.ord.nextElementSibling.textContent = '';
    }

    if (max) {
        if (Number(max) < 0) {
            form.max.nextElementSibling.textContent = 'Maximal Price cannot be smaller than 0';
            hasError = true;
        }
    }

    if (minRating) {
        const rating = Number(minRating);
        if (rating < 1 || rating > 5) {
            form.rat.nextElementSibling.textContent = 'Rating needs to be between 1 and 5';
            hasError = true;
        }
    }

    if (minOrders) {
        if (Number(minOrders) < 0) {
            form.ord.nextElementSibling.textContent = 'Minimal orders cannot be negative';
            hasError = true;
        }
    }

    if (!hasError) {
        const parameters = new URLSearchParams(new FormData(form)).toString();

        fetch ('../pages/filter.php?' + parameters, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then (response => response.text())
        .then(html => document.querySelector('.profile-content').innerHTML = html)
        .catch (error => {
            console.error("Error loading Filters", error);
        })
    }
});

