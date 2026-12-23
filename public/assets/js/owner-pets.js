function validateAddPet()
{
    let name = document.getElementById("petName").value.trim();
    let breed = document.getElementById("petBreed").value.trim();
    let age = Number(document.getElementById("petAge").value);
    let weight = Number(document.getElementById("petWeight").value);

    if (name === "" || breed === "" || isNaN(age) || isNaN(weight)) {
        alert("Error: Please fill out all fields.");
        return false;
    }
    if (age < 0 || weight < 0) {
        alert("Error: Age and weight cannot be negative numbers.");
        return false;
    }
    return true;
}

function validateEditPet()
{
    let age = Number(document.getElementById("editAge").value);
    let weight = Number(document.getElementById("editWeight").value);

    if (isNaN(age) || isNaN(weight)) {
        alert("Error: Please fill out all fields.");
        return false;
    }
    if (age < 0 || weight < 0) {
        alert("Error: Age and weight cannot be negative numbers.");
        return false;
    }
    return true;
}
