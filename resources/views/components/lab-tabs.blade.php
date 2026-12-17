<nav aria-label="Modul Data Lab" class="lab-tabs">
    <a href="{{ route('data-lab') }}" @if(request()->routeIs('data-lab')) aria-current="page" @endif>Pola peminjaman</a>
    <a href="{{ route('data-lab.topsis') }}" @if(request()->routeIs('data-lab.topsis')) aria-current="page" @endif>Simulator TOPSIS</a>
    <a href="{{ route('data-lab.library') }}" @if(request()->routeIs('data-lab.library')) aria-current="page" @endif>Library Analytics</a>
    <a href="{{ route('data-lab.associations') }}" @if(request()->routeIs('data-lab.associations')) aria-current="page" @endif>FP-Growth</a>
</nav>
