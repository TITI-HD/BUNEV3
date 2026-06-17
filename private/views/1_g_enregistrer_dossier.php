<main id="main-content" class="flex-1 p-4 md:p-8 overflow-y-auto bg-gray-50 min-h-screen">
    <!-- max-w-2xl au lieu de 3xl pour un formulaire plus compact -->
    <div class="max-w-2xl mx-auto">
        
        <!-- Titre réduit -->
        <h1 class="text-lg md:text-2xl font-bold text-gray-800 mb-6 uppercase tracking-wide text-center">
            Enregistrement Dossier
        </h1>

        <!-- Padding réduit (p-5 md:p-8) et bordure plus fine -->
        <div class="bg-white p-5 md:p-8 rounded-xl border border-gray-200 shadow-lg">
            
            <!-- Espacement réduit entre les champs (space-y-5) -->
            <form action="index.php?page=g_do_enregistrer_dossier" method="POST" class="space-y-5 md:space-y-6">
                
                <h3 class="text-sm md:text-base font-black text-gray-800 border-b-2 border-green-600 pb-1 uppercase">
                    Informations Générales
                </h3>
                
                <!-- Noms du demandeur -->
                <div class="space-y-1.5">
                    <label class="block text-gray-600 font-bold uppercase text-[10px]">Noms du demandeur :</label>
                    <input type="text" name="noms_demandeur" required 
                        placeholder="Nom complet"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:border-green-500 outline-none transition text-sm">
                </div>

                <!-- Grille : Contact et Adresse -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="block text-gray-600 font-bold uppercase text-[10px]">Contact :</label>
                        <input type="tel" name="contact" required 
                            placeholder="Ex: +237..."
                            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:border-green-500 outline-none transition text-sm">
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-gray-600 font-bold uppercase text-[10px]">Adresse :</label>
                        <input type="text" name="address" required 
                            placeholder="Quartier / Ville"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:border-green-500 outline-none transition text-sm">
                    </div>
                </div>

                <!-- Bouton plus compact -->
                <div class="flex justify-center pt-4 border-t border-gray-50">
                    <button type="submit" 
                        class="w-full md:w-auto bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-10 rounded-full shadow-md transition transform hover:-translate-y-0.5 active:scale-95 uppercase tracking-wider text-xs md:text-sm">
                        Enregistrer le dossier
                    </button>
                </div>

            </form>
        </div>
    </div>
</main>

</div>
