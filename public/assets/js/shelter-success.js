function validateStory()
{
    let petName = document.getElementById("storyPetName").value.trim();
    let breed = document.getElementById("storyBreed").value.trim();
    let adopter = document.getElementById("storyAdopter").value.trim();
    let quote = document.getElementById("storyQuote").value.trim();

    if (petName === "" || breed === "" || adopter === "" || quote === "") {
        alert("Error: Please fill out all required success story fields.");
        return false;
    }
    return true;
}

function validateMessage()
{
    let to = document.getElementById("messageTo").value.trim();
    let body = document.getElementById("messageBody").value.trim();

    if (to === "" || body.length < 10) {
        alert("Error: Select a recipient and enter a message (10+ chars).");
        return false;
    }
    return true;
}
