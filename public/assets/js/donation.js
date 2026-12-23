function validateDonation()
{
    let email = document.getElementById("donorEmail").value.trim();
    let amount = Number(document.getElementById("donationAmount").value);

    if (email === "" || isNaN(amount)) {
        alert("Error: Please fill out all required fields.");
        return false;
    }
    if (!email.includes("@")) {
        alert("Error: Please enter a valid email address.");
        return false;
    }
    if (amount < 10) {
        alert("Error: Minimum donation amount is 10 BDT.");
        return false;
    }
    return true;
}
