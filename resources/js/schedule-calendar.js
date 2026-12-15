import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import listPlugin from '@fullcalendar/list';
import interactionPlugin from '@fullcalendar/interaction';
import idLocale from '@fullcalendar/core/locales/id';

document.addEventListener('DOMContentLoaded', () => {
    const element = document.getElementById('schedule-calendar');

    if (!element) {
        return;
    }

    const eventsUrl = element.dataset.eventsUrl;
    const filterForm = document.getElementById('calendar-filters');

    const query = () => {
        if (!filterForm) return '';
        const params = new URLSearchParams(new FormData(filterForm));
        params.delete('start');
        params.delete('end');
        return params.toString();
    };

    const calendar = new Calendar(element, {
        plugins: [dayGridPlugin, timeGridPlugin, listPlugin, interactionPlugin],
        initialView: 'dayGridMonth',
        locale: idLocale,
        height: 'auto',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listMonth',
        },
        buttonText: {
            today: 'Hari ini',
            month: 'Bulan',
            week: 'Minggu',
            list: 'Daftar',
        },
        eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
        displayEventEnd: true,
        events: (info, successCallback, failureCallback) => {
            const params = new URLSearchParams({
                start: info.startStr,
                end: info.endStr,
            });

            const extra = query();
            if (extra) {
                extra.split('&').forEach((part) => {
                    const [key, value] = part.split('=');
                    if (key && value) params.set(key, decodeURIComponent(value.replace(/\+/g, ' ')));
                });
            }

            fetch(`${eventsUrl}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            })
                .then((response) => {
                    if (!response.ok) throw new Error('Gagal memuat jadwal.');
                    return response.json();
                })
                .then((payload) => successCallback(payload.events ?? []))
                .catch(failureCallback);
        },
        eventDidMount: (info) => {
            const props = info.event.extendedProps;
            info.el.title = [
                props.number,
                props.status,
                props.scheme ? `Skema: ${props.scheme}` : null,
                props.tuk ? `TUK: ${props.tuk}` : null,
                props.capacity ? `Peserta: ${props.capacity}` : null,
            ].filter(Boolean).join('\n');
        },
    });

    calendar.render();

    filterForm?.addEventListener('submit', (event) => {
        event.preventDefault();
        calendar.refetchEvents();
    });

    filterForm?.querySelectorAll('select, input').forEach((field) => {
        field.addEventListener('change', () => calendar.refetchEvents());
    });
});
