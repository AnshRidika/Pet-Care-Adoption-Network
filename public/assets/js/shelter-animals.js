function validateAnimal()
{
    let name = document.getElementById("animalName").value.trim();
    let breed = document.getElementById("animalBreed").value.trim();
    let age = Number(document.getElementById("animalAge").value);

    if (name === "" || breed === "" || isNaN(age) || age < 0) {
        alert("Error: Please enter a valid animal name, breed, and non-negative age.");
        return false;
    }
    return true;
}
