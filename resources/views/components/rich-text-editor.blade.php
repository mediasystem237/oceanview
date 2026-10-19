@props(['name', 'value' => '', 'placeholder' => 'Écrivez ici…'])

<div x-data="richTextEditor(@js($value), @js($placeholder))" class="border border-base-300 rounded-box overflow-hidden" {{ $attributes }}>
    <input type="hidden" name="{{ $name }}" x-ref="field">

    <div class="flex flex-wrap gap-1 p-2 border-b border-base-300 bg-base-200">
        <button type="button" class="btn btn-xs" :class="{ 'btn-active': isActive('bold') }" @click="run(c => c.toggleBold().run())" aria-label="Gras"><strong>G</strong></button>
        <button type="button" class="btn btn-xs italic" :class="{ 'btn-active': isActive('italic') }" @click="run(c => c.toggleItalic().run())" aria-label="Italique">I</button>
        <button type="button" class="btn btn-xs underline" :class="{ 'btn-active': isActive('underline') }" @click="run(c => c.toggleUnderline().run())" aria-label="Souligné">U</button>
        <button type="button" class="btn btn-xs line-through" :class="{ 'btn-active': isActive('strike') }" @click="run(c => c.toggleStrike().run())" aria-label="Barré">S</button>

        <div class="divider divider-horizontal mx-0"></div>

        <button type="button" class="btn btn-xs" :class="{ 'btn-active': isActive('heading', { level: 2 }) }" @click="run(c => c.toggleHeading({ level: 2 }).run())" aria-label="Titre 2">H2</button>
        <button type="button" class="btn btn-xs" :class="{ 'btn-active': isActive('heading', { level: 3 }) }" @click="run(c => c.toggleHeading({ level: 3 }).run())" aria-label="Titre 3">H3</button>
        <button type="button" class="btn btn-xs" :class="{ 'btn-active': isActive('bulletList') }" @click="run(c => c.toggleBulletList().run())" aria-label="Liste à puces">•</button>
        <button type="button" class="btn btn-xs" :class="{ 'btn-active': isActive('orderedList') }" @click="run(c => c.toggleOrderedList().run())" aria-label="Liste numérotée">1.</button>

        <div class="divider divider-horizontal mx-0"></div>

        <button type="button" class="btn btn-xs" :class="{ 'btn-active': isActive({ textAlign: 'left' }) }" @click="run(c => c.setTextAlign('left').run())" aria-label="Aligner à gauche">⟸</button>
        <button type="button" class="btn btn-xs" :class="{ 'btn-active': isActive({ textAlign: 'center' }) }" @click="run(c => c.setTextAlign('center').run())" aria-label="Centrer">⟺</button>
        <button type="button" class="btn btn-xs" :class="{ 'btn-active': isActive({ textAlign: 'right' }) }" @click="run(c => c.setTextAlign('right').run())" aria-label="Aligner à droite">⟹</button>

        <div class="divider divider-horizontal mx-0"></div>

        <button type="button" class="btn btn-xs" :class="{ 'btn-active': isActive('link') }" @click="setLink()" aria-label="Insérer un lien">Lien</button>
    </div>

    <div x-ref="editor"></div>
</div>
