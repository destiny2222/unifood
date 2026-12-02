@push('styles')
    <style>
        .careers__job { position: relative; background: #fff; border-radius: 12px; box-shadow: var(--boxShadow); padding: 28px; transition: box-shadow .3s; }
        .careers__job:hover { box-shadow: rgba(69, 135, 27, .25) 0 8px 24px; }
        .careers__job.is-unavailable { opacity: .8; }
        .careers__job h3 { font-size: 22px; margin-bottom: 10px; }
        .careers__job h3 a { color: var(--colorBlack); }
        .careers__job h3 a::after { content: ""; position: absolute; inset: 0; }
        .careers__job h3 a:hover { color: var(--colorPrimary); }
        .careers__chips { display: flex; flex-wrap: wrap; gap: 8px; margin: 0; padding: 0; list-style: none; }
        .careers__chips li { background: #f1f6ed; color: var(--colorBlack); border-radius: 30px; padding: 4px 14px; font-size: 14px; font-weight: 500; }
        .careers__badge { display: inline-block; border-radius: 30px; padding: 6px 16px; font-size: 14px; font-weight: 600; white-space: nowrap; }
        .careers__badge.is-open { background: #e3f1d9; color: var(--colorPrimary); }
        .careers__badge.is-filled { background: #fff1d6; color: #9a6400; }
        .careers__badge.is-closed { background: #eee; color: var(--paraColor); }
        .careers__panel { background: #fff; border-radius: 12px; box-shadow: var(--boxShadow); padding: 32px; }
        .careers__facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 16px; background: #f1f6ed; border-radius: 10px; padding: 20px; margin: 24px 0; }
        .careers__facts dt { font-size: 13px; text-transform: uppercase; letter-spacing: .05em; color: var(--paraColor); font-weight: 600; }
        .careers__facts dd { margin: 4px 0 0; font-weight: 600; color: var(--colorBlack); }
        .careers__requirements { list-style: none; padding: 0; }
        .careers__requirements li { position: relative; padding-left: 28px; margin-bottom: 8px; }
        .careers__requirements li::before { content: "\2713"; position: absolute; left: 0; color: var(--colorPrimary); font-weight: 700; }
        .careers__form label { display: block; font-weight: 600; color: var(--colorBlack); margin-bottom: 6px; }
        .careers__form input[type=text], .careers__form input[type=email], .careers__form input[type=tel], .careers__form input[type=file], .careers__form textarea { width: 100%; border: 1px solid #e1e1e1; border-radius: 5px; padding: 12px 16px; }
        .careers__form button { background: var(--gradiantBg); color: #fff; border: 0; border-radius: 30px; padding: 12px 28px; font-weight: 600; width: 100%; }
        .careers__form button:hover { background: var(--gradiantHoverBg); }
        .careers__closed { background: var(--gradiantBg); color: #fff; border-radius: 12px; padding: 32px; }
        .careers__closed h3, .careers__closed p { color: #fff; }
        .careers__closed a { display: inline-block; background: #fff; color: var(--colorPrimary); border-radius: 30px; padding: 10px 24px; font-weight: 600; margin-top: 10px; }
        @media (min-width: 992px) { .careers__sticky { position: sticky; top: 110px; } }
    </style>
@endpush
