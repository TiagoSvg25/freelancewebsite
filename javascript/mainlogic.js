import {showAuthForm} from 'authPopup.js';


function handleClickedCategory(categoryName, isLoggedIn) {
    if (isLoggedIn) {
        window.location.href = `filter.php?category=${encodeURIComponent(categoryName)}`;
    } else {
        showAuthForm();
    }
}