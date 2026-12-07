<?php $__env->startSection('title', 'Memorization'); ?>
<?php $__env->startSection('user-role', 'Quran memorization tracker'); ?>

<?php $__env->startSection('content'); ?>
<?php
    $surahs = [
        1=>'Al-Fatiha',2=>'Al-Baqarah',3=>"Ali 'Imran",4=>"An-Nisa",5=>"Al-Ma'idah",
        6=>"Al-An'am",7=>"Al-A'raf",8=>'Al-Anfal',9=>'At-Tawbah',10=>'Yunus',
        11=>'Hud',12=>'Yusuf',13=>"Ar-Ra'd",14=>'Ibrahim',15=>'Al-Hijr',
        16=>'An-Nahl',17=>"Al-Isra",18=>'Al-Kahf',19=>'Maryam',20=>'Ta-Ha',
        21=>"Al-Anbiya",22=>'Al-Hajj',23=>"Al-Mu'minun",24=>'An-Nur',25=>'Al-Furqan',
        26=>"Ash-Shu'ara",27=>'An-Naml',28=>'Al-Qasas',29=>"Al-'Ankabut",30=>'Ar-Rum',
        31=>'Luqman',32=>'As-Sajdah',33=>'Al-Ahzab',34=>'Saba',35=>'Fatir',
        36=>'Ya-Sin',37=>"As-Saffat",38=>'Sad',39=>'Az-Zumar',40=>'Ghafir',
        41=>'Fussilat',42=>"Ash-Shura",43=>'Az-Zukhruf',44=>'Ad-Dukhan',45=>'Al-Jathiyah',
        46=>'Al-Ahqaf',47=>'Muhammad',48=>'Al-Fath',49=>'Al-Hujurat',50=>'Qaf',
        51=>'Adh-Dhariyat',52=>'At-Tur',53=>'An-Najm',54=>'Al-Qamar',55=>'Ar-Rahman',
        56=>"Al-Waqi'ah",57=>'Al-Hadid',58=>'Al-Mujadila',59=>'Al-Hashr',60=>'Al-Mumtahanah',
        61=>'As-Saf',62=>"Al-Jumu'ah",63=>'Al-Munafiqun',64=>'At-Taghabun',65=>'At-Talaq',
        66=>'At-Tahrim',67=>'Al-Mulk',68=>'Al-Qalam',69=>'Al-Haqqah',70=>"Al-Ma'arij",
        71=>'Nuh',72=>'Al-Jinn',73=>'Al-Muzzammil',74=>'Al-Muddaththir',75=>'Al-Qiyamah',
        76=>'Al-Insan',77=>'Al-Mursalat',78=>"An-Naba",79=>"An-Nazi'at",80=>"'Abasa",
        81=>'At-Takwir',82=>'Al-Infitar',83=>'Al-Mutaffifin',84=>'Al-Inshiqaq',85=>'Al-Buruj',
        86=>'At-Tariq',87=>"Al-A'la",88=>'Al-Ghashiyah',89=>'Al-Fajr',90=>'Al-Balad',
        91=>'Ash-Shams',92=>'Al-Layl',93=>'Ad-Duha',94=>'Ash-Sharh',95=>'At-Tin',
        96=>"Al-'Alaq",97=>'Al-Qadr',98=>'Al-Bayyinah',99=>'Az-Zalzalah',100=>"Al-'Adiyat",
        101=>"Al-Qari'ah",102=>'At-Takathur',103=>"Al-'Asr",104=>'Al-Humazah',105=>'Al-Fil',
        106=>'Quraysh',107=>"Al-Ma'un",108=>'Al-Kawthar',109=>'Al-Kafirun',110=>'An-Nasr',
        111=>'Al-Masad',112=>'Al-Ikhlas',113=>'Al-Falaq',114=>'An-Nas',
    ];
?>

<div class="memorization-page">
    <header class="student-page-header">
        <div>
            <span class="student-page-eyebrow">QURAN MEMORIZATION</span>
            <h2>Memorization</h2>
            <p>Choose any surah, review its ayahs, track progress, and memorize ayah by ayah.</p>
        </div>
        <span class="stat-badge"><i class="fas fa-book-quran"></i> 114 Surahs</span>
    </header>

    <section class="memorization-panel">
        <div class="memorization-toolbar">
            <div>
                <h3>Surah status</h3>
                <p>Open a surah to read it or start a memorization session.</p>
            </div>
            <input type="search" id="surahFilter" placeholder="Search surah name or number..." aria-label="Search surahs">
        </div>

        <div class="memorization-grid surah-grid" id="surahGrid">
            <?php $__currentLoopData = $surahs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $number => $name): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route('student.memorization.surah', ['surah_number' => $number])); ?>"
                   class="surah-card"
                   data-surah-name="<?php echo e(strtolower($name)); ?>"
                   data-surah-number="<?php echo e($number); ?>">
                    <span class="surah-number"><?php echo e($number); ?></span>
                    <span class="surah-card-copy">
                        <span class="surah-name"><?php echo e($name); ?></span>
                        <span class="surah-action">Open surah <i class="fas fa-arrow-right"></i></span>
                    </span>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var filter = document.getElementById('surahFilter');
    if (!filter) return;
    filter.addEventListener('input', function () {
        var query = this.value.toLowerCase().trim();
        document.querySelectorAll('#surahGrid .surah-card').forEach(function (card) {
            var name = card.getAttribute('data-surah-name') || '';
            var number = card.getAttribute('data-surah-number') || '';
            card.style.display = !query || name.includes(query) || number.includes(query) ? '' : 'none';
        });
    });
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.student', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\mohdf\OneDrive\Desktop\SawjatulTajweed\resources\views/students/memorization.blade.php ENDPATH**/ ?>