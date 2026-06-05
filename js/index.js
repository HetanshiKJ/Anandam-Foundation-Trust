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