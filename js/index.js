const heroImages = document.querySelectorAll('.s1-img-container .image');
const imgContainer = document.querySelector('.s1-img-container');
const navBtn = document.querySelectorAll('.navigation-buttons .nav-btn');
console.log(navBtn);
let i = 0;

function imageRotation(){
    heroImages[i].classList.remove('active-img');
    navBtn[i].classList.remove('active-nav-btn')
    i = (i+1) % heroImages.length;
    heroImages[i].classList.add('active-img');
    navBtn[i].classList.add('active-nav-btn')
}

let rotationInterval = setInterval(imageRotation, 5000);

imgContainer.addEventListener('mouseenter', (event) =>{
    clearInterval(rotationInterval);
})
imgContainer.addEventListener('mouseleave', (event) =>{
    rotationInterval = setInterval(imageRotation, 5000);
})

//course filter
const allTags = document.querySelectorAll('.tags');
const courseCards = document.querySelectorAll('.course-card');
const counter = document.querySelector('.no');
const courseSpelling = document.querySelector('.course-spelling');

// console.log(allTags, courseCards);

allTags.forEach(tag => {
    tag.addEventListener('click', () =>{
        document.querySelector('.active-ct').classList.remove('active-ct');
        tag.classList.add('active-ct');

        const tagCategory = tag.getAttribute('data-target');

        let courseCount = 0;

        courseCards.forEach(course =>{
            const courseCategory = course.getAttribute('data-category');

            if(tagCategory === 'all' || tagCategory === courseCategory){
                course.style.display = "block";
                console.log('tagCategory');
                courseCount++;
            }
            else{
                course.style.display = "none";
            }

            if(courseCount === 1){
                courseSpelling.innerHTML = 'course';
            }
            else{
                courseSpelling.innerHTML = 'courses';
            }
            counter.innerHTML = courseCount;
        });
    });
});

//navigation: mobile menu
const hamburger = document.querySelector('.ri-menu-line');
const mobileMenu = document.querySelector('.mobile-menu');
let menuOpen = false;
console.log(hamburger, menuOpen, mobileMenu);

hamburger.addEventListener('click', () =>{
    if (menuOpen === false)
    {
        mobileMenu.style.display = 'flex';
        menuOpen = true;
        hamburger.style.color = 'var(--dpink)';
    }
    else if (menuOpen === true)
    {
        mobileMenu.style.display = "none";
        menuOpen = false;
        hamburger.style.color = 'var(--black)';
    }
});