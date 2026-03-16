document.addEventListener("DOMContentLoaded", function() {
    
  
    const searchInput = document.getElementById("searchInput");
    const filterRadios = document.querySelectorAll('input[name="filter"]');
    const topicCards = document.querySelectorAll(".topic-card");

    if (searchInput && topicCards.length > 0) {
        
        function applyTopicFilters() {
            const searchText = searchInput.value.toLowerCase();
            let selectedFilter = "all";

            filterRadios.forEach(radio => {
                if (radio.checked) {
                    selectedFilter = radio.value.toLowerCase();
                }
            });

            topicCards.forEach(card => {
                const title = card.querySelector("h3").textContent.toLowerCase();
                const description = card.querySelector(".description").textContent.toLowerCase();
                const category = (card.dataset.category || "").toLowerCase();
                const hasSolution = parseInt(card.dataset.hasSolution, 10) === 1;
                const isRestricted = parseInt(card.dataset.isRestricted, 10) === 1;

                const matchesSearch = title.includes(searchText) || description.includes(searchText);
                
                let matchesFilter = false;

                if (selectedFilter === "all") {
                    matchesFilter = true;
                } else if (selectedFilter === "has-solution") {
                    matchesFilter = hasSolution;
                } else if (selectedFilter === "restricted") {
                    matchesFilter = isRestricted;
                } else {
                    matchesFilter = category === selectedFilter;
                }

                if (matchesSearch && matchesFilter) {
                    card.style.display = "flex";
                } else {
                    card.style.display = "none";
                }
            });
        }
        
        searchInput.addEventListener("input", applyTopicFilters);
        filterRadios.forEach(radio => {
            radio.addEventListener("change", applyTopicFilters);
        });
    }

    
    const postCards = document.querySelectorAll(".post-card");
    const postFilterRadios = document.querySelectorAll('input[name="postFilter"]');
    const complexityFilterRadios = document.querySelectorAll('input[name="complexityFilter"]');
    
   
    function applyPostFilters() {
        let selectedPostFilter = "all";
        let selectedComplexity = "all";
        
      
        postFilterRadios.forEach(radio => {
            if (radio.checked) {
                selectedPostFilter = radio.value;
            }
        });
        
       
        if (complexityFilterRadios.length > 0) {
            complexityFilterRadios.forEach(radio => {
                if (radio.checked) {
                    selectedComplexity = radio.value;
                }
            });
        }
        
        
        
        postCards.forEach(card => {
            const isSolution = card.dataset.solution === '1';
            const status = card.dataset.status;
            const complexity = card.dataset.complexity;
            
            
            let matchesPostFilter = false;
            
            if (selectedPostFilter === "all") {
                matchesPostFilter = true;
            } else if (selectedPostFilter === "has-solution") {
                matchesPostFilter = isSolution;
            } else if (selectedPostFilter === "unsolved") {
                matchesPostFilter = status === "unsolved";
            } else if (selectedPostFilter === "solved") {
                matchesPostFilter = status === "solved";
            } else {
                
                matchesPostFilter = true;
            }
            
            
            let matchesComplexity = false;
            if (selectedComplexity === "all") {
                matchesComplexity = true;
            } else {
                matchesComplexity = complexity === selectedComplexity;
            }
            
            
            if (matchesPostFilter && matchesComplexity) {
                card.style.display = "block";
            } else {
                card.style.display = "none";
            }
        });
        
        
    }
    
    
    postFilterRadios.forEach(radio => {
        radio.addEventListener("change", applyPostFilters);
    });
    
    if (complexityFilterRadios.length > 0) {
        complexityFilterRadios.forEach(radio => {
            radio.addEventListener("change", applyPostFilters);
        });
    }
    
    const filterSection = document.querySelector('.posts-filter');
    if (filterSection) {
      
        if (!document.querySelector('.btn-reset')) {
            const showAllBtn = document.createElement('button');
            showAllBtn.textContent = 'Reset Filters';
            showAllBtn.className = 'btn-small btn-reset';
            showAllBtn.style.marginLeft = '15px';
            showAllBtn.onclick = function() {
               
                const allPostRadio = document.querySelector('input[name="postFilter"][value="all"]');
                if (allPostRadio) allPostRadio.checked = true;
                
                if (complexityFilterRadios.length > 0) {
                    const allComplexityRadio = document.querySelector('input[name="complexityFilter"][value="all"]');
                    if (allComplexityRadio) allComplexityRadio.checked = true;
                }
                
                applyPostFilters();
            };
            
            filterSection.appendChild(showAllBtn);
        }
    }
    
  
    applyPostFilters();
});