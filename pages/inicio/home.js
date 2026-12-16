const menu = document.querySelector('#menu');
const links = document.querySelector('#links');
function toggleMenu(open) {
    menu.setAttribute('aria-expanded', String(open));
    links.classList.toggle('open', open);
}
menu.addEventListener('click', () => toggleMenu(!links.classList.contains('open')));
links.addEventListener('click', () => toggleMenu(false));
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && links.classList.contains('open')) {
        toggleMenu(false);
        menu.focus();
    }
});

const vacancies = [
    [2, 4, 0, 1, 3, 0, 2],
    [0, 1, 2, 2, 0, 1, 3],
    [1, 0, 1, 0, 2, 1, 0],
];
const species = document.querySelectorAll('.species button');
const days = document.querySelectorAll('.days button');
let animal = 0;
let day = 0;

function renderDemo() {
    species.forEach((button, index) => button.setAttribute('aria-pressed', index === animal));
    days.forEach((button, index) => {
        button.setAttribute('aria-pressed', index === day);
        button.classList.toggle('full', vacancies[animal][index] === 0);
    });
    const count = vacancies[animal][day];
    const status = count === 0 ? 'Lotado' : count === 1 ? '1 vaga' : count + ' vagas';
    document.querySelector('.demo output').textContent =
        days[day].textContent + '/01 · ' + species[animal].textContent + ' · ' + status;
}
species.forEach((button, index) => button.onclick = () => {
    animal = index;
    renderDemo();
});
days.forEach((button, index) => button.onclick = () => {
    day = index;
    renderDemo();
});
renderDemo();
