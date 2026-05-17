const heroImages = document.getElementsByClassName('image');
const imgContainer = document.querySelector('.img-container')
console.log(heroImages);
let i = 0;

function imageRotation(){
    heroImages[i].classList.remove('active-img');
    i = (i+1) % heroImages.length;
    heroImages[i].classList.add('active-img');
}

let rotationInterval = setInterval(imageRotation, 5000);

imgContainer.addEventListener('mouseenter', (event) =>{
    clearInterval(rotationInterval);
})
imgContainer.addEventListener('mouseleave', (event) =>{
    rotationInterval = setInterval(imageRotation, 5000);
})
