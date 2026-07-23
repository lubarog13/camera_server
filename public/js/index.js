function deleteOldestPhotos() {
    fetch('delete.php', {
        headers: {
            'Token': token
        },
        method: 'DELETE'
    }).then(response => {
        if (response.status === 200) {
            getPhotos();
            document.querySelector('.btn-pagination').innerHTML = '';
        } else {
            console.error(response.statusText);
        }
    })
    .catch(error => console.error(error));
}
function setLedToggle() {
    const tab1 = document.querySelector('label[for="tab-1"]');
    const tab2 = document.querySelector('label[for="tab-2"]');
    const tab3 = document.querySelector('label[for="tab-3"]');
    tab1.addEventListener('click', () => {
        toggleLedState(true);
    });
    tab2.addEventListener('click', () => {
        toggleLedState(false);
    });
    tab3.addEventListener('click', () => {
        toggleLedState(false, true);
    });
}
function setCurrentLedState() {
    const tab1 = document.getElementById('tab-1');
    const tab2 = document.getElementById('tab-2');
    const tab3 = document.getElementById('tab-3');
    tab1.checked = currentLedState;
    tab2.checked = !currentLedState;
}
function toggleLedState(state, reset = false) {
    currentLedState = state;
    const formData = new FormData();
    formData.append('led_state', state ? 'true' : 'false');
    formData.append('priority', reset ? 'reset' : 'high');
    fetch('getledstate.php', {
        headers: {
            'Token': token
        },
        method: 'POST',
        body: formData
    }).then(response => response.json())
    .then(data => {
        currentLedState = data.led_state === 'true';
        setCurrentLedState();
    });
}
function toggleServoState() {
    const formData = new FormData();
    formData.append('led_state', currentLedState ? 'true' : 'false');
    formData.append('servo_state', currentServoState=='true' ? 'false' : 'true');
    fetch('getledstate.php', {
        headers: {
            'Token': token
        },
        method: 'POST',
        body: formData
    }).then(response => response.json())
    .then(data => {
        currentServoState = data.servo_state;
    });
}

function getPhotos(page = null) {
    const urlSearchParams = new URLSearchParams(window.location.search);
    let currentPage = 1;
    if (urlSearchParams.has('page')) {
        currentPage = urlSearchParams.get('page');
    }
        if (page !== null && currentPage != page) {
            const url = new URL(window.location.href);
            url.searchParams.set('page', page);
            window.history.pushState({}, '', url.toString());
            document.querySelectorAll('.btn-pagination button').forEach(button => button.classList.add('pseudo'));
            document.querySelector('.btn-pagination button[onclick="getPhotos(' + page + ')"]').classList.remove('pseudo');
        }
    else if (page === null) {
        page = currentPage;
    }
    fetch('get_photos.php?page=' + page + '&limit=10', {
        headers: {
            'Token': token
        },
        method: 'GET'
    }).then(response => response.json())
    .then(data => {
        document.querySelector('.swiper-wrapper').innerHTML = data.map(photo => `<div class='swiper-slide'><img style='width: 100%; height: auto; object-fit: cover;' src='${photo.url}' alt='${photo.name}'><div class='swiper-slide-caption'> Фото от ${photo.date_formatted}</div></div>`).join('');
        swiper.update();
        document.getElementById('total-photos').innerHTML = `<b>Всего фото:</b> ${data.length}`;
        document.getElementById('last-update').innerHTML = `<b>Последнее обновление данных:</b> ${new Date().toLocaleString()}`;
    }).catch(error => {
        console.error(error);
    });
}
let interval = null;
window.onload = function() {
    setCurrentLedState();
    setLedToggle();
    interval = setInterval(getPhotos, 10000);
}
window.onbeforeunload = function() {
    stopInterval();
};
function stopInterval() {
    clearInterval(interval);
}
