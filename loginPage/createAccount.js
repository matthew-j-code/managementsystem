document.addEventListener('DOMContentLoaded', () => {
    const createAccount = document.getElementById('createAccountBtn');

    if (createAccount) {
        createAccount.addEventListener('click', () => {
            window.location.href = '../CreateAccount/createAccountPage.php';
        });
    } else {
        console.error("Register button not found");
    }
});
