function validateMessage()
{
    let to = document.getElementById("messageTo").value.trim();
    let body = document.getElementById("messageBody").value.trim();

    if (to === "" || body === "") {
        alert("Error: Please select a recipient and write a message.");
        return false;
    }
    if (body.length < 10) {
        alert("Error: Message must be at least 10 characters long.");
        return false;
    }
    return true;
}

function validateReview()
{
    let target = document.getElementById("reviewTarget").value.trim();
    let rating = document.getElementById("rating").value;
    let text = document.getElementById("reviewText").value.trim();

    if (target === "" || rating === "" || text === "") {
        alert("Error: Please fill out all review fields.");
        return false;
    }
    if (text.length < 10) {
        alert("Error: Review must be at least 10 characters long.");
        return false;
    }
    return true;
}
